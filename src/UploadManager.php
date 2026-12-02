<?php
declare(strict_types=1);

class UploadManager
{
    private const INDEX_FILE = UPLOADS_DIR . '/index.json';

    private static function loadIndex(): array
    {
        if (!is_file(self::INDEX_FILE)) {
            return [];
        }
        $raw = @file_get_contents(self::INDEX_FILE);
        if ($raw === false) {
            return [];
        }
        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : [];
    }

    private static function saveIndex(array $index): void
    {
        file_put_contents(
            self::INDEX_FILE,
            json_encode($index, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }

    public static function storeUploadedFiles(array $filesInput): array
    {
        $maxBytes = ((int) Config::get('max_upload_size_mb', 25)) * 1024 * 1024;
        $imageMimes = Config::get('allowed_image_mimes', [
            'image/png',
            'image/jpeg',
            'image/webp',
            'image/gif',
        ]);

        $normalized = self::normalizeFilesArray($filesInput);
        $index = self::loadIndex();
        $saved = [];
        $errors = [];

        $subDir = gmdate('Ymd');
        $targetBase = UPLOADS_DIR . '/' . $subDir;
        if (!is_dir($targetBase)) {
            @mkdir($targetBase, 0775, true);
        }

        foreach ($normalized as $file) {
            if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                $errors[] = sprintf('Failed to upload %s (error code %d).', (string) ($file['name'] ?? 'file'), (int) ($file['error'] ?? -1));
                continue;
            }

            $size = (int) ($file['size'] ?? 0);
            if ($size <= 0 || $size > $maxBytes) {
                $errors[] = sprintf('File %s exceeds size limit (%d MB).', (string) ($file['name'] ?? 'file'), (int) Config::get('max_upload_size_mb', 25));
                continue;
            }

            $originalName = basename((string) ($file['name'] ?? 'upload.bin'));
            $safeBase = preg_replace('/[^a-zA-Z0-9._-]/', '_', $originalName) ?: 'upload.bin';
            $safeBase = ltrim($safeBase, '.');
            if ($safeBase === '') {
                $safeBase = 'upload.bin';
            }

            $id = generate_id('att');
            $storedName = $id . '_' . $safeBase;
            $relPath = $subDir . '/' . $storedName;
            $absPath = UPLOADS_DIR . '/' . $relPath;

            if (!move_uploaded_file((string) $file['tmp_name'], $absPath)) {
                if (!@rename((string) $file['tmp_name'], $absPath)) {
                    $errors[] = sprintf('Could not save %s to disk.', $originalName);
                    continue;
                }
            }

            $mime = self::detectMime($absPath, (string) ($file['type'] ?? 'application/octet-stream'));
            $isImage = in_array($mime, $imageMimes, true);

            $record = [
                'id' => $id,
                'name' => $originalName,
                'size' => $size,
                'mime' => $mime,
                'is_image' => $isImage,
                'rel_path' => $relPath,
                'path' => $absPath,
                'url' => '/api/file.php?id=' . rawurlencode($id),
                'created_at' => gmdate('c'),
            ];

            $index[$id] = $record;
            $saved[] = self::publicView($record);
        }

        if (!empty($saved)) {
            self::saveIndex($index);
        }

        return [
            'attachments' => $saved,
            'errors' => $errors,
        ];
    }

    public static function resolveByIds(array $ids): array
    {
        $index = self::loadIndex();
        $result = [];

        foreach ($ids as $rawId) {
            $id = is_array($rawId) ? (string) ($rawId['id'] ?? '') : (string) $rawId;
            if ($id !== '' && isset($index[$id])) {
                $record = $index[$id];
                if (is_file((string) ($record['path'] ?? ''))) {
                    $result[] = $record;
                }
            }
        }

        return $result;
    }

    public static function getById(string $id): ?array
    {
        $index = self::loadIndex();
        if (!isset($index[$id])) {
            return null;
        }
        $record = $index[$id];
        if (!is_file((string) ($record['path'] ?? ''))) {
            return null;
        }
        return $record;
    }

    public static function publicView(array $record): array
    {
        return [
            'id' => $record['id'],
            'name' => $record['name'],
            'size' => $record['size'],
            'mime' => $record['mime'],
            'is_image' => $record['is_image'],
            'url' => $record['url'],
        ];
    }

    private static function normalizeFilesArray(array $files): array
    {
        $out = [];
        if (isset($files['name']) && is_array($files['name'])) {
            $count = count($files['name']);
            for ($i = 0; $i < $count; $i++) {
                $out[] = [
                    'name' => $files['name'][$i] ?? '',
                    'type' => $files['type'][$i] ?? '',
                    'tmp_name' => $files['tmp_name'][$i] ?? '',
                    'error' => $files['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                    'size' => $files['size'][$i] ?? 0,
                ];
            }
        } elseif (isset($files['name'])) {
            $out[] = $files;
        }
        return $out;
    }

    private static function detectMime(string $path, string $fallback): string
    {
        if (function_exists('finfo_open')) {
            $finfo = @finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $detected = @finfo_file($finfo, $path);
                finfo_close($finfo);
                if (is_string($detected) && $detected !== '') {
                    return $detected;
                }
            }
        }
        if (function_exists('mime_content_type')) {
            $detected = @mime_content_type($path);
            if (is_string($detected) && $detected !== '') {
                return $detected;
            }
        }
        return $fallback !== '' ? $fallback : 'application/octet-stream';
    }
}

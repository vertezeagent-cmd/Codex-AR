<?php
declare(strict_types=1);

class SessionStore
{
    private static function sanitizeId(string $id): string
    {
        return preg_replace('/[^a-zA-Z0-9_-]/', '', $id) ?: '';
    }

    private static function pathFor(string $id): string
    {
        return SESSIONS_DIR . '/' . self::sanitizeId($id) . '.json';
    }

    public static function create(string $title = 'New Chat', ?string $workingDir = null, ?string $model = null): array
    {
        $now = gmdate('c');
        $resolvedModel = $model ?: (string) Config::get('model', 'auto');
        if ($resolvedModel === '' || strtolower($resolvedModel) === 'gpt-5-codex') {
            $resolvedModel = 'auto';
        }

        $session = [
            'id' => generate_id('sess'),
            'title' => trim($title) !== '' ? trim($title) : 'New Chat',
            'thread_id' => null,
            'model' => $resolvedModel,
            'working_dir' => $workingDir ?: (string) Config::get('working_dir', getcwd()),
            'created_at' => $now,
            'updated_at' => $now,
            'messages' => [],
        ];

        self::save($session);
        return $session;
    }

    public static function get(string $id): ?array
    {
        $clean = self::sanitizeId($id);
        if ($clean === '') {
            return null;
        }
        $path = self::pathFor($clean);
        if (!is_file($path)) {
            return null;
        }
        $raw = file_get_contents($path);
        if ($raw === false) {
            return null;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return null;
        }

        if (isset($decoded['model']) && strtolower((string) $decoded['model']) === 'gpt-5-codex') {
            $decoded['model'] = 'auto';
        }

        return $decoded;
    }

    public static function save(array $session): void
    {
        $id = self::sanitizeId((string) ($session['id'] ?? ''));
        if ($id === '') {
            return;
        }
        $session['updated_at'] = gmdate('c');
        file_put_contents(
            self::pathFor($id),
            json_encode($session, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            LOCK_EX
        );
    }

    public static function listAll(): array
    {
        $files = glob(SESSIONS_DIR . '/*.json') ?: [];
        $items = [];

        foreach ($files as $file) {
            $raw = @file_get_contents($file);
            if ($raw === false) {
                continue;
            }
            $data = json_decode($raw, true);
            if (!is_array($data) || empty($data['id'])) {
                continue;
            }
            $model = (string) ($data['model'] ?? Config::get('model', 'auto'));
            if ($model === '' || strtolower($model) === 'gpt-5-codex') {
                $model = 'auto';
            }
            $items[] = [
                'id' => $data['id'],
                'title' => $data['title'] ?? 'New Chat',
                'model' => $model,
                'working_dir' => $data['working_dir'] ?? Config::get('working_dir'),
                'thread_id' => $data['thread_id'] ?? null,
                'message_count' => is_array($data['messages'] ?? null) ? count($data['messages']) : 0,
                'created_at' => $data['created_at'] ?? '',
                'updated_at' => $data['updated_at'] ?? '',
            ];
        }

        usort($items, static fn($a, $b) => strcmp((string) $b['updated_at'], (string) $a['updated_at']));
        return $items;
    }

    public static function appendMessage(string $sessionId, array $message): ?array
    {
        $session = self::get($sessionId);
        if ($session === null) {
            return null;
        }

        $message['id'] = $message['id'] ?? generate_id('msg');
        $message['timestamp'] = $message['timestamp'] ?? gmdate('c');
        $session['messages'][] = $message;

        if (($session['title'] ?? 'New Chat') === 'New Chat' && ($message['role'] ?? '') === 'user') {
            $snippet = trim(preg_replace('/\s+/u', ' ', (string) ($message['content'] ?? '')));
            if ($snippet !== '') {
                $session['title'] = mb_substr($snippet, 0, 48, 'UTF-8')
                    . (mb_strlen($snippet, 'UTF-8') > 48 ? '...' : '');
            } elseif (!empty($message['attachments'])) {
                $firstName = (string) ($message['attachments'][0]['name'] ?? 'Attachment');
                $session['title'] = mb_substr($firstName, 0, 48, 'UTF-8');
            }
        }

        self::save($session);
        return $session;
    }

    public static function updateFields(string $sessionId, array $fields): ?array
    {
        $session = self::get($sessionId);
        if ($session === null) {
            return null;
        }

        foreach (['title', 'thread_id', 'model', 'working_dir'] as $key) {
            if (array_key_exists($key, $fields)) {
                $session[$key] = $fields[$key];
            }
        }

        self::save($session);
        return $session;
    }

    public static function delete(string $id): bool
    {
        $path = self::pathFor($id);
        if (is_file($path)) {
            return @unlink($path);
        }
        return false;
    }
}

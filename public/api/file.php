<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

$id = trim((string) ($_GET['id'] ?? ''));
if ($id === '') {
    http_response_code(400);
    exit('Missing file id');
}

$record = UploadManager::getById($id);
if ($record === null) {
    http_response_code(404);
    exit('File not found');
}

$realBase = realpath(UPLOADS_DIR);
$realFile = realpath((string) $record['path']);

if ($realBase === false || $realFile === false || !str_starts_with($realFile, $realBase . DIRECTORY_SEPARATOR)) {
    http_response_code(403);
    exit('Forbidden');
}

$mime = (string) ($record['mime'] ?? 'application/octet-stream');
$disposition = !empty($record['is_image']) ? 'inline' : 'attachment';
$safeName = str_replace(['"', "\r", "\n"], '', (string) ($record['name'] ?? basename($realFile)));

header('Content-Type: ' . $mime);
header('Content-Length: ' . (string) filesize($realFile));
header('Content-Disposition: ' . $disposition . '; filename="' . $safeName . '"');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=86400');

readfile($realFile);
exit;

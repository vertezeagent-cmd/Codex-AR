<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

if (empty($_FILES['files']) && empty($_FILES['file'])) {
    json_response(['ok' => false, 'error' => 'No files received'], 400);
}

$input = !empty($_FILES['files']) ? $_FILES['files'] : $_FILES['file'];
$result = UploadManager::storeUploadedFiles($input);

if (empty($result['attachments']) && !empty($result['errors'])) {
    json_response([
        'ok' => false,
        'error' => implode(' ', $result['errors']),
        'errors' => $result['errors'],
    ], 400);
}

json_response([
    'ok' => true,
    'attachments' => $result['attachments'],
    'errors' => $result['errors'],
]);

<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    json_response(['ok' => false, 'error' => 'Method not allowed'], 405);
}

$body = read_json_body();
$requestId = trim((string) ($body['request_id'] ?? ''));
$sessionId = trim((string) ($body['session_id'] ?? ''));

if ($requestId === '' && $sessionId === '') {
    json_response(['ok' => false, 'error' => 'Provide request_id or session_id'], 400);
}

$stopped = ProcessManager::requestStop($requestId, $sessionId);

json_response([
    'ok' => true,
    'stopped' => $stopped,
]);

<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    $id = trim((string) ($_GET['id'] ?? ''));
    if ($id !== '') {
        $session = SessionStore::get($id);
        if ($session === null) {
            json_response(['ok' => false, 'error' => 'Session not found'], 404);
        }
        json_response(['ok' => true, 'session' => $session]);
    }

    json_response([
        'ok' => true,
        'sessions' => SessionStore::listAll(),
    ]);
}

if ($method === 'POST') {
    $body = read_json_body();
    $action = (string) ($body['action'] ?? 'create');

    if ($action === 'rename') {
        $id = trim((string) ($body['id'] ?? ''));
        $title = trim((string) ($body['title'] ?? ''));
        if ($id === '' || $title === '') {
            json_response(['ok' => false, 'error' => 'Missing id or title'], 400);
        }
        $updated = SessionStore::updateFields($id, ['title' => mb_substr($title, 0, 80, 'UTF-8')]);
        if ($updated === null) {
            json_response(['ok' => false, 'error' => 'Session not found'], 404);
        }
        json_response(['ok' => true, 'session' => $updated]);
    }

    $title = (string) ($body['title'] ?? 'New Chat');
    $workingDir = isset($body['working_dir']) ? (string) $body['working_dir'] : null;
    $model = isset($body['model']) ? (string) $body['model'] : null;
    $session = SessionStore::create($title, $workingDir, $model);
    json_response(['ok' => true, 'session' => $session], 201);
}

if ($method === 'DELETE') {
    $id = trim((string) ($_GET['id'] ?? ''));
    if ($id === '') {
        $body = read_json_body();
        $id = trim((string) ($body['id'] ?? ''));
    }
    if ($id === '') {
        json_response(['ok' => false, 'error' => 'Missing session id'], 400);
    }

    ProcessManager::requestStop('', $id);
    $deleted = SessionStore::delete($id);
    json_response(['ok' => $deleted]);
}

json_response(['ok' => false, 'error' => 'Method not allowed'], 405);

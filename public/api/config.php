<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    json_response([
        'ok' => true,
        'config' => Config::all(),
    ]);
}

if ($method === 'POST') {
    $body = read_json_body();
    $updated = Config::update($body);
    json_response([
        'ok' => true,
        'config' => $updated,
    ]);
}

json_response(['ok' => false, 'error' => 'Method not allowed'], 405);

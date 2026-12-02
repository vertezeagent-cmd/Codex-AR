<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

$config = Config::all();
$codexPath = resolve_codex_binary((string) $config['codex_bin']);
$codexVersion = null;

if ($codexPath !== null) {
    $out = @shell_exec(escapeshellarg($codexPath) . ' --version 2>&1');
    if (is_string($out) && trim($out) !== '') {
        $codexVersion = trim(strtok($out, "\n") ?: $out);
    }
}

json_response([
    'ok' => true,
    'app' => [
        'name' => $config['app_name'],
        'version' => $config['app_version'],
    ],
    'environment' => [
        'php_version' => PHP_VERSION,
        'os' => PHP_OS_FAMILY,
        'is_termux' => is_termux_env(),
        'workers' => getenv('PHP_CLI_SERVER_WORKERS') ?: '1',
    ],
    'codex' => [
        'installed' => $codexPath !== null,
        'path' => $codexPath,
        'version' => $codexVersion,
    ],
    'config' => $config,
]);

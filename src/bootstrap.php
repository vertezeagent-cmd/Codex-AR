<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
define('STORAGE_DIR', APP_ROOT . '/storage');
define('SESSIONS_DIR', STORAGE_DIR . '/sessions');
define('UPLOADS_DIR', STORAGE_DIR . '/uploads');
define('RUN_DIR', STORAGE_DIR . '/run');
define('CONFIG_FILE', STORAGE_DIR . '/config.json');

foreach ([STORAGE_DIR, SESSIONS_DIR, UPLOADS_DIR, RUN_DIR] as $dir) {
    if (!is_dir($dir)) {
        @mkdir($dir, 0775, true);
    }
}

require_once __DIR__ . '/Config.php';
require_once __DIR__ . '/SessionStore.php';
require_once __DIR__ . '/ProcessManager.php';
require_once __DIR__ . '/UploadManager.php';
require_once __DIR__ . '/CodexRunner.php';

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function read_json_body(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}

function generate_id(string $prefix = ''): string
{
    try {
        $hex = bin2hex(random_bytes(8));
    } catch (Throwable $e) {
        $hex = substr(md5(uniqid((string) mt_rand(), true)), 0, 16);
    }
    return $prefix !== '' ? $prefix . '_' . $hex : $hex;
}

function is_termux_env(): bool
{
    return getenv('TERMUX_VERSION') !== false
        || str_contains((string) getenv('PREFIX'), 'com.termux');
}

function resolve_codex_binary(string $configured): ?string
{
    $configured = trim($configured);
    if ($configured === '') {
        $configured = 'codex';
    }

    if (str_contains($configured, '/') && is_executable($configured)) {
        return $configured;
    }

    $candidates = [];
    $pathEnv = getenv('PATH') ?: '';
    foreach (explode(PATH_SEPARATOR, $pathEnv) as $dir) {
        if ($dir !== '') {
            $candidates[] = rtrim($dir, '/') . '/' . $configured;
        }
    }

    $prefix = getenv('PREFIX') ?: '';
    $home = getenv('HOME') ?: '';
    $extraDirs = array_filter([
        $prefix !== '' ? $prefix . '/bin' : '',
        $home !== '' ? $home . '/.npm-global/bin' : '',
        $home !== '' ? $home . '/.local/bin' : '',
        '/usr/local/bin',
        '/usr/bin',
    ]);

    foreach ($extraDirs as $dir) {
        $candidates[] = rtrim($dir, '/') . '/' . $configured;
    }

    foreach (array_unique($candidates) as $bin) {
        if (is_file($bin) && is_executable($bin)) {
            return $bin;
        }
    }

    $which = @shell_exec('command -v ' . escapeshellarg($configured) . ' 2>/dev/null');
    if (is_string($which)) {
        $which = trim($which);
        if ($which !== '' && is_executable($which)) {
            return $which;
        }
    }

    return null;
}

<?php
declare(strict_types=1);

require_once dirname(__DIR__, 2) . '/src/bootstrap.php';

$requested = trim((string) ($_GET['path'] ?? ''));
if ($requested === '') {
    $requested = (string) Config::get('working_dir', getenv('HOME') ?: getcwd());
}

$resolved = realpath($requested);
if ($resolved === false || !is_dir($resolved)) {
    $fallback = getenv('HOME') ?: getcwd();
    $resolved = realpath((string) $fallback) ?: '/';
}

$entries = @scandir($resolved);
$dirs = [];

if (is_array($entries)) {
    foreach ($entries as $entry) {
        if ($entry === '.' || $entry === '..') {
            continue;
        }
        $full = rtrim($resolved, '/') . '/' . $entry;
        if (@is_dir($full) && @is_readable($full)) {
            $dirs[] = [
                'name' => $entry,
                'path' => $full,
                'hidden' => str_starts_with($entry, '.'),
            ];
        }
    }
}

usort($dirs, static function ($a, $b) {
    if ($a['hidden'] !== $b['hidden']) {
        return $a['hidden'] ? 1 : -1;
    }
    return strcasecmp($a['name'], $b['name']);
});

$parent = dirname($resolved);
if ($parent === $resolved) {
    $parent = null;
}

json_response([
    'ok' => true,
    'current' => $resolved,
    'parent' => $parent,
    'home' => getenv('HOME') ?: '/',
    'directories' => $dirs,
]);

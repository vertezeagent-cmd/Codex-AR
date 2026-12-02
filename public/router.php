<?php
declare(strict_types=1);

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
$uri = is_string($uri) ? rawurldecode($uri) : '/';

$publicDir = __DIR__;
$requestedFile = realpath($publicDir . $uri);

if (
    $uri !== '/'
    && $requestedFile !== false
    && str_starts_with($requestedFile, $publicDir . DIRECTORY_SEPARATOR)
    && is_file($requestedFile)
) {
    if (pathinfo($requestedFile, PATHINFO_EXTENSION) === 'php') {
        require $requestedFile;
        return true;
    }
    return false;
}

require $publicDir . '/index.php';
return true;

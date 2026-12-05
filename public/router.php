<?php
declare(strict_types=1);

$publicRoot = realpath(__DIR__);
$requestedPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$requestedFile = realpath(__DIR__ . DIRECTORY_SEPARATOR . ltrim($requestedPath, '/\\'));

if (
    $requestedPath !== '/'
    && $requestedFile !== false
    && str_starts_with($requestedFile, $publicRoot . DIRECTORY_SEPARATOR)
    && is_file($requestedFile)
) {
    return false;
}

require __DIR__ . '/index.php';

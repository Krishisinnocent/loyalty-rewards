<?php
/** Router for PHP's built-in server (used by start.bat). */
declare(strict_types=1);

$path = rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH) ?: '/');
$file = realpath(__DIR__ . $path);

// Serve real static files from /public/assets directly.
if ($file !== false && is_file($file) && strpos($file, __DIR__ . DIRECTORY_SEPARATOR . 'assets') === 0) {
    return false;
}
require __DIR__ . '/index.php';

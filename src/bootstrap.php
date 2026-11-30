<?php
declare(strict_types=1);

/**
 * Loaded by the web front controller, the setup script and the tests.
 */

if (PHP_VERSION_ID < 80000) {
    exit('PHP 8.0 or newer is required. Install a current XAMPP release.');
}

define('BASE_PATH', dirname(__DIR__));

spl_autoload_register(static function (string $class): void {
    if (strncmp($class, 'App\\', 4) !== 0) {
        return;
    }
    $file = __DIR__ . '/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

\App\Support\Config::load(BASE_PATH . '/.env');
date_default_timezone_set(\App\Support\Config::get('APP_TIMEZONE', 'Asia/Kolkata'));
require __DIR__ . '/helpers.php';

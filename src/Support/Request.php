<?php
declare(strict_types=1);

namespace App\Support;

/** Read-only access to the current HTTP request. */
final class Request
{
    public static function method(): string
    {
        return $_SERVER['REQUEST_METHOD'] ?? 'GET';
    }

    /**
     * Folder the app is served from: '' with start.bat, or something like
     * '/loyalty-rewards' when the project sits inside XAMPP's htdocs.
     */
    public static function basePath(): string
    {
        if (PHP_SAPI === 'cli-server') {
            return '';
        }
        $base = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/')), '/');
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        // The root .htaccess hides "/public" from the address bar.
        if (substr($base, -7) === '/public' && strpos($path, $base . '/') !== 0 && $path !== $base) {
            $base = substr($base, 0, -7);
        }
        return $base;
    }

    /** The route, for example "/owner/batches". */
    public static function path(): string
    {
        $path = rawurldecode(parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/');
        $base = self::basePath();
        if ($base !== '' && strpos($path, $base) === 0) {
            $path = substr($path, strlen($base));
        }
        if (strpos($path, '/index.php') === 0) {
            $path = substr($path, 10);
        }
        return '/' . trim($path, '/');
    }

    /** A form field as text. Arrays sent by a tampered form become ''. */
    public static function post(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    public static function query(string $key): string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    /** A whole number from the form, or null if it is anything else. */
    public static function postInt(string $key): ?int
    {
        $value = trim(self::post($key));
        return preg_match('/^-?\d{1,9}$/D', $value) === 1 ? (int) $value : null;
    }

    public static function queryInt(string $key, int $default = 0): int
    {
        $value = self::query($key);
        return preg_match('/^\d{1,9}$/D', $value) === 1 ? (int) $value : $default;
    }

    /** Only REMOTE_ADDR: forwarded-for headers can be faked by the sender. */
    public static function ip(): string
    {
        return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 45);
    }
}

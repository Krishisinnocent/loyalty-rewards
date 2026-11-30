<?php
declare(strict_types=1);

namespace App\Support;

/** Session handling, flash messages and CSRF tokens. */
final class Session
{
    private const IDLE_SECONDS = 1800;

    public static function start(): void
    {
        $secure = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('boxpoints');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => Request::basePath() . '/',
            'secure' => $secure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
        if (isset($_SESSION['seen']) && time() - $_SESSION['seen'] > self::IDLE_SECONDS) {
            $expired = isset($_SESSION['user_id']);
            self::reset();
            if ($expired) {
                self::flash('info', 'You were signed out after 30 minutes without activity.');
            }
        }
        $_SESSION['seen'] = time();
    }

    public static function login(int $userId): void
    {
        $intended = $_SESSION['intended'] ?? null;
        self::reset();
        $_SESSION['user_id'] = $userId;
        $_SESSION['seen'] = time();
        if ($intended !== null) {
            $_SESSION['intended'] = $intended;
        }
    }

    /** Clears all data and issues a new session ID (prevents fixation). */
    public static function reset(): void
    {
        $_SESSION = [];
        session_regenerate_id(true);
    }

    public static function userId(): ?int
    {
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    /** @param mixed $value */
    public static function put(string $key, $value): void
    {
        $_SESSION[$key] = $value;
    }

    /** @return mixed */
    public static function get(string $key)
    {
        return $_SESSION[$key] ?? null;
    }

    /** @return mixed Reads a value and removes it. */
    public static function pull(string $key)
    {
        $value = $_SESSION[$key] ?? null;
        unset($_SESSION[$key]);
        return $value;
    }

    public static function flash(string $type, string $message): void
    {
        $_SESSION['flash'][] = [$type, $message];
    }

    public static function csrfToken(): string
    {
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function checkCsrf(string $token): bool
    {
        return $token !== '' && hash_equals(self::csrfToken(), $token);
    }
}

<?php
declare(strict_types=1);

namespace App;

use App\Support\Config;
use App\Support\Database;
use App\Support\Request;
use App\Support\Session;
use App\Support\View;

/** Handles one web request: security headers, routing, access checks, errors. */
final class App
{
    public static function run(): void
    {
        self::securityHeaders();
        ob_start();
        try {
            Session::start();
            self::dispatch();
        } catch (\Throwable $error) {
            self::fail($error);
        }
    }

    private static function dispatch(): void
    {
        View::share('appName', Config::get('APP_NAME', 'BoxPoints'));
        View::share('path', Request::path());
        View::share('user', null);

        $method = Request::method() === 'HEAD' ? 'GET' : Request::method();
        $route = (require __DIR__ . '/routes.php')[$method . ' ' . Request::path()] ?? null;
        if ($route === null) {
            self::message(404, 'Page not found', 'Check the address, or go back to the home page.');
            return;
        }
        [$class, $action, $who] = $route;

        $db = Database::connect();
        // Load the user on every request, so blocking takes effect immediately.
        $user = null;
        if (Session::userId() !== null) {
            $user = $db->one('SELECT id, role, name, email, status FROM users WHERE id = ?', [Session::userId()]);
            if ($user === null || $user['status'] !== 'active') {
                Session::reset();
                Session::flash('error', 'This account is blocked. Contact the factory.');
                $user = null;
            }
        }
        View::share('user', $user);
        if ($user !== null && $user['role'] === 'owner') {
            View::share('queue', [
                'claims' => (int) $db->value("SELECT COUNT(*) FROM claims WHERE status = 'pending'"),
                'redemptions' => (int) $db->value("SELECT COUNT(*) FROM redemptions WHERE status = 'requested'"),
            ]);
        }

        // Every form submission must carry this session's secret token.
        if ($method === 'POST' && !Session::checkCsrf(Request::post('_token'))) {
            self::message(419, 'This form has expired', 'Go back, reload the page and send it again.');
            return;
        }

        if ($who === 'guest' && $user !== null) {
            self::redirect($user['role'] === 'owner' ? '/owner' : '/dashboard');
            return;
        }
        if (($who === 'customer' || $who === 'owner') && $user === null) {
            if (Request::path() === '/claim') {
                Session::put('intended', '/claim');
                Session::flash('info', 'Sign in or create an account to claim your box.');
            }
            self::redirect('/login');
            return;
        }
        if (($who === 'customer' || $who === 'owner') && $user['role'] !== $who) {
            self::message(403, 'You cannot open this page', 'Your account does not have access to it.');
            return;
        }

        (new $class($db, $user))->$action();
    }

    private static function redirect(string $path): void
    {
        header('Location: ' . url($path), true, 303);
    }

    private static function message(int $status, string $title, string $message): void
    {
        http_response_code($status);
        View::render('errors/message', ['title' => $title, 'message' => $message]);
    }

    /** Unexpected errors are logged; visitors never see technical details. */
    private static function fail(\Throwable $error): void
    {
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        @file_put_contents(
            BASE_PATH . '/storage/app.log',
            '[' . date('c') . '] ' . $error . PHP_EOL,
            FILE_APPEND | LOCK_EX
        );
        $message = 'Something went wrong. Please try again in a moment.';
        if (Config::get('APP_ENV') === 'local') {
            if ($error instanceof \PDOException) {
                $message = 'The database is not reachable. Start MySQL in the XAMPP Control Panel, run setup.bat once, then reload.';
            } elseif (strpos($error->getMessage(), 'APP_KEY') === 0) {
                $message = $error->getMessage();
            }
        }
        http_response_code(500);
        View::share('appName', Config::get('APP_NAME', 'BoxPoints'));
        View::share('user', null);
        View::share('path', '/');
        View::render('errors/message', ['title' => 'We could not load this page', 'message' => $message]);
    }

    private static function securityHeaders(): void
    {
        header_remove('X-Powered-By');
        header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'none'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: same-origin');
        header('Cache-Control: no-store');
    }
}

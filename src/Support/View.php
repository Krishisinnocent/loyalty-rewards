<?php
declare(strict_types=1);

namespace App\Support;

/** Renders PHP templates from /views inside a shared layout. */
final class View
{
    /** @var array<string,mixed> Values every template can use, such as the user. */
    private static array $shared = [];

    /** @param mixed $value */
    public static function share(string $key, $value): void
    {
        self::$shared[$key] = $value;
    }

    /** @param array<string,mixed> $data */
    public static function render(string $view, array $data = [], string $layout = 'main'): void
    {
        $data += self::$shared;
        $content = self::capture($view, $data);
        echo self::capture("layouts/$layout", $data + ['content' => $content]);
    }

    /** @param array<string,mixed> $data */
    public static function capture(string $view, array $data = []): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require BASE_PATH . "/views/$view.php";
        return (string) ob_get_clean();
    }
}

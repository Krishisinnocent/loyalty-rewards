<?php
declare(strict_types=1);

namespace App\Support;

/** Reads KEY=value settings from the .env file. */
final class Config
{
    /** @var array<string,string> */
    private static array $values = [];

    public static function load(string $path): void
    {
        if (!is_file($path)) {
            return;
        }
        foreach (file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) {
                continue;
            }
            [$key, $value] = explode('=', $line, 2);
            $value = trim($value);
            if (strlen($value) >= 2 && $value[0] === '"' && substr($value, -1) === '"') {
                $value = substr($value, 1, -1);
            }
            self::$values[trim($key)] = $value;
        }
        // The web tests point a temporary server at the test database.
        $testDb = getenv('BOXPOINTS_TEST_DB');
        if (is_string($testDb) && substr($testDb, -5) === '_test') {
            self::$values['DB_NAME'] = $testDb;
        }
    }

    public static function get(string $key, string $default = ''): string
    {
        return self::$values[$key] ?? $default;
    }

    public static function int(string $key, int $default): int
    {
        $value = self::get($key);
        return ctype_digit($value) ? (int) $value : $default;
    }

    /** Used by the tests to try different fraud thresholds. */
    public static function set(string $key, string $value): void
    {
        self::$values[$key] = $value;
    }

    /** The secret used to hash box codes. Refuses to run with the placeholder. */
    public static function appKey(): string
    {
        $key = self::get('APP_KEY');
        if (strlen($key) < 32) {
            throw new \RuntimeException('APP_KEY is missing. Run setup.bat (or: php database/setup.php).');
        }
        return $key;
    }
}

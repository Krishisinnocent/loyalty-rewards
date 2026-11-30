<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Config;

/**
 * Box codes: 12 random characters, shown as XXXX-XXXX-XXXX.
 *
 * The alphabet has no 0/O or 1/I/L so printed codes are easy to read.
 * 31^12 is about 7.9 x 10^17 possibilities, far too many to guess.
 */
final class CodeGenerator
{
    public const ALPHABET = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
    public const LENGTH = 12;

    public static function random(int $length = self::LENGTH): string
    {
        $code = '';
        $max = strlen(self::ALPHABET) - 1;
        for ($i = 0; $i < $length; $i++) {
            $code .= self::ALPHABET[random_int(0, $max)]; // cryptographically secure
        }
        return $code;
    }

    public static function format(string $code): string
    {
        return implode('-', str_split($code, 4));
    }

    /** Cleans up what a customer typed. Returns null if it cannot be a code. */
    public static function normalize(string $input): ?string
    {
        $code = strtoupper(preg_replace('/[\s\-]+/', '', $input) ?? '');
        $pattern = '/^[' . self::ALPHABET . ']{' . self::LENGTH . '}$/D';
        return preg_match($pattern, $code) === 1 ? $code : null;
    }

    /** HMAC with a server secret: a stolen database does not reveal usable codes. */
    public static function hash(string $normalizedCode): string
    {
        return hash_hmac('sha256', $normalizedCode, Config::appKey());
    }
}

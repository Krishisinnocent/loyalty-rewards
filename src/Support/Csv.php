<?php
declare(strict_types=1);

namespace App\Support;

final class Csv
{
    /**
     * Sends rows as a CSV download.
     *
     * @param string[] $header
     * @param iterable<array<int,mixed>> $rows
     */
    public static function download(string $filename, array $header, iterable $rows): void
    {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . preg_replace('/[^A-Za-z0-9._\-]/', '_', $filename) . '"');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF"); // lets Excel read UTF-8
        fputcsv($out, $header, ',', '"', '');
        foreach ($rows as $row) {
            fputcsv($out, array_map([self::class, 'safe'], array_values($row)), ',', '"', '');
        }
        fclose($out);
    }

    /** Stops spreadsheet programs from running a cell as a formula. */
    public static function safe($value): string
    {
        $text = (string) $value;
        return preg_match('/^[=+\-@\t\r]/', $text) === 1 && !is_numeric($text) ? "'" . $text : $text;
    }
}

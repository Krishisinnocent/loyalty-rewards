<?php
declare(strict_types=1);

use App\Support\Database;

/** Runs schema.sql one statement at a time. */
function load_schema(Database $db): void
{
    $sql = file_get_contents(__DIR__ . '/schema.sql');
    $sql = preg_replace('/^\s*--.*$/m', '', $sql);
    foreach (preg_split('/;\s*$/m', $sql) as $statement) {
        if (trim($statement) !== '') {
            $db->pdo()->exec($statement);
        }
    }
}

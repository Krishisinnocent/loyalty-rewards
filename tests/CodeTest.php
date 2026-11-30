<?php
declare(strict_types=1);

use App\Services\CodeGenerator;

test('codes use 12 unambiguous characters and do not repeat', function (): void {
    $seen = [];
    for ($i = 0; $i < 2000; $i++) {
        $code = CodeGenerator::random();
        check(preg_match('/^[23456789A-HJKMNP-Z]{12}$/', $code) === 1, "Bad code $code");
        $seen[$code] = true;
    }
    equals(2000, count($seen));
});

test('typed codes are normalised (spaces, hyphens, lower case)', function (): void {
    equals('ABCDEFGHJKMN', CodeGenerator::normalize(' abcd-efgh jkmn '));
    equals(null, CodeGenerator::normalize('ABCD-EFGH-JKM'));
    equals(null, CodeGenerator::normalize('ABCD-EFGH-JKMO'));
    equals(null, CodeGenerator::normalize("ABCD-EFGH-JKMN' OR 1=1"));
});

test('plain codes are never stored in the database', function (): void {
    $db = reset_database();
    $f = fixtures($db, 5);
    $row = $db->one('SELECT code_hash, code_hint FROM codes ORDER BY id LIMIT 1');
    $plain = str_replace('-', '', $f['codes'][0]);
    equals(CodeGenerator::hash($plain), $row['code_hash']);
    equals(substr($plain, -4), $row['code_hint']);
    equals(0, (int) $db->value('SELECT COUNT(*) FROM codes WHERE code_hash = ?', [$plain]));
});

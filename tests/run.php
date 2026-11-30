<?php
/** Run all tests:  php tests/run.php   (or double-click test.bat) */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/lib.php';

try {
    reset_database();
} catch (PDOException $error) {
    fwrite(STDERR, "Cannot reach MySQL: {$error->getMessage()}\nStart MySQL in the XAMPP Control Panel.\n");
    exit(1);
}
foreach (glob(__DIR__ . '/*Test.php') as $file) {
    echo "Loading " . basename($file) . "\n";
    require $file;
}
echo "\n";
$failed = run_tests();
\App\Support\Database::connect('')->pdo()->exec('DROP DATABASE IF EXISTS `' . test_db_name() . '`');
exit($failed === 0 ? 0 : 1);

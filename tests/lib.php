<?php
/**
 * A very small test runner so that nothing has to be installed with Composer.
 * Tests use a separate database (<DB_NAME>_test) that is rebuilt on each run.
 */
declare(strict_types=1);

use App\Services\BatchService;
use App\Services\ProductService;
use App\Services\RewardService;
use App\Support\Config;
use App\Support\Database;

require dirname(__DIR__) . '/src/bootstrap.php';
require dirname(__DIR__) . '/database/lib.php';

$GLOBALS['tests'] = [];

function test(string $name, callable $body): void
{
    $GLOBALS['tests'][] = [$name, $body];
}

function check(bool $condition, string $message = 'Condition was false'): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

/** @param mixed $expected @param mixed $actual */
function equals($expected, $actual, string $message = ''): void
{
    check($expected === $actual, trim($message . ' Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true)));
}

function refused(callable $action, string $fragment): void
{
    try {
        $action();
    } catch (\App\Support\DomainException $error) {
        check(stripos($error->getMessage(), $fragment) !== false, "Wrong refusal: {$error->getMessage()}");
        return;
    }
    throw new RuntimeException("Expected a refusal containing '$fragment'");
}

function test_db_name(): string
{
    return Config::get('DB_NAME', 'loyalty_rewards') . '_test';
}

function reset_database(): Database
{
    $name = test_db_name();
    $server = Database::connect('');
    $server->pdo()->exec("DROP DATABASE IF EXISTS `$name`");
    $server->pdo()->exec("CREATE DATABASE `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $db = Database::connect($name);
    load_schema($db);
    // Fixed thresholds, whatever the local .env says.
    foreach ([
        'MAX_FAILED_ATTEMPTS' => '5', 'LOCKOUT_MINUTES' => '15', 'IP_MAX_FAILED_ATTEMPTS' => '20',
        'REVIEW_AFTER_CLAIMS_PER_DAY' => '5', 'MAX_CLAIMS_PER_DAY' => '20',
        'REVIEW_ACCOUNTS_PER_IP' => '3', 'MAX_SIGNUPS_PER_IP_PER_DAY' => '10',
    ] as $key => $value) {
        Config::set($key, $value);
    }
    return $db;
}

/** Owner, two customers, one product (100 points) and one active batch. */
function fixtures(Database $db, int $quantity = 30): array
{
    $user = static function (string $role, string $email) use ($db): int {
        return $db->insert(
            'INSERT INTO users (role, name, email, password_hash, signup_ip) VALUES (?, ?, ?, ?, ?)',
            [$role, ucfirst(strstr($email, '@', true)), $email, password_hash('password123', PASSWORD_BCRYPT, ['cost' => 4]), '10.0.0.1']
        );
    };
    $f = [
        'owner' => $user('owner', 'owner@test.local'),
        'alice' => $user('customer', 'alice@test.local'),
        'bob' => $user('customer', 'bob@test.local'),
    ];
    $f['user'] = $user;
    $f['product'] = (new ProductService($db))->save(null, 'Test box', 'TB-01', 100, true);
    $batches = new BatchService($db);
    $batch = $batches->create($f['product'], $quantity, date('Y-m-d', strtotime('+30 days')), $f['owner']);
    $batches->activate($batch['id']);
    $f['batch'] = $batch['id'];
    $f['codes'] = $batch['codes'];
    $f['reward'] = (new RewardService($db))->save(null, 'Mug', 'A mug', 100, 3, true);
    return $f;
}

/**
 * Starts several PHP processes and releases them at the same moment, once every
 * one of them has connected to the database.
 *
 * @param array<int,array<int,string>> $jobs Arguments for tests/worker.php
 * @return string[] One result per process
 */
function in_parallel(array $jobs): array
{
    $running = [];
    foreach ($jobs as $arguments) {
        $command = array_merge([PHP_BINARY, __DIR__ . '/worker.php', test_db_name()], $arguments);
        $process = proc_open($command, [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['redirect', 1]], $pipes);
        $running[] = [$process, $pipes];
    }
    foreach ($running as [, $pipes]) {
        $line = trim((string) fgets($pipes[1]));
        check($line === 'ready', "Worker did not start: $line");
    }
    foreach ($running as [, $pipes]) {
        fwrite($pipes[0], "go\n");
        fclose($pipes[0]);
    }
    $results = [];
    foreach ($running as [$process, $pipes]) {
        $results[] = trim(stream_get_contents($pipes[1]));
        fclose($pipes[1]);
        proc_close($process);
    }
    return $results;
}

/** @return int Number of failed tests. */
function run_tests(): int
{
    $failed = 0;
    foreach ($GLOBALS['tests'] as [$name, $body]) {
        try {
            $body();
            echo "  PASS  $name\n";
        } catch (Throwable $error) {
            $failed++;
            echo "  FAIL  $name\n        {$error->getMessage()} ({$error->getFile()}:{$error->getLine()})\n";
        }
    }
    $total = count($GLOBALS['tests']);
    echo "\n" . ($total - $failed) . " of $total tests passed.\n";
    return $failed;
}

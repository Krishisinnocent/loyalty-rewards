<?php
/** Helper for the concurrency tests: performs one action in its own process. */
declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

use App\Services\ClaimService;
use App\Services\RewardService;
use App\Support\Database;
use App\Support\DomainException;

if (PHP_SAPI !== 'cli') {
    exit;
}
[, $dbName, $action, $userId, $target, $extra] = $argv;
$db = Database::connect($dbName);
// Report readiness, then wait until every other worker is ready too.
echo "ready\n";
fgets(STDIN);
try {
    if ($action === 'claim') {
        echo (new ClaimService($db))->claim((int) $userId, $target, $extra)['status'];
    } else {
        (new RewardService($db))->redeem((int) $userId, (int) $target, $extra);
        echo 'redeemed';
    }
} catch (DomainException $error) {
    echo 'refused';
}

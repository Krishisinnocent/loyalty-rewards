<?php
declare(strict_types=1);

use App\Services\ClaimService;
use App\Services\PointsLedger;
use App\Services\RewardService;

$token = static fn (): string => bin2hex(random_bytes(16));

test('redeeming spends points and reduces stock', function () use ($token): void {
    $db = reset_database();
    $f = fixtures($db);
    (new ClaimService($db))->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    $voucher = (new RewardService($db))->redeem($f['alice'], $f['reward'], $token());
    check(preg_match('/^RW-[A-Z2-9]{8}$/', $voucher) === 1);
    equals(0, (new PointsLedger($db))->balance($f['alice']));
    equals(2, (int) $db->value('SELECT stock FROM rewards'));
});

test('redeeming without enough points is refused', function () use ($token): void {
    $db = reset_database();
    $f = fixtures($db);
    refused(fn () => (new RewardService($db))->redeem($f['alice'], $f['reward'], $token()), 'more points');
    equals(3, (int) $db->value('SELECT stock FROM rewards'));
});

test('out-of-stock and hidden rewards are refused', function () use ($token): void {
    $db = reset_database();
    $f = fixtures($db);
    $rewards = new RewardService($db);
    $rewards->save($f['reward'], 'Mug', '', 100, 0, true);
    refused(fn () => $rewards->redeem($f['alice'], $f['reward'], $token()), 'out of stock');
    $rewards->save($f['reward'], 'Mug', '', 100, 5, false);
    refused(fn () => $rewards->redeem($f['alice'], $f['reward'], $token()), 'no longer available');
});

test('resending the same form does not redeem twice', function () use ($token): void {
    $db = reset_database();
    $f = fixtures($db);
    $claims = new ClaimService($db);
    $claims->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    $claims->claim($f['alice'], $f['codes'][1], '10.0.0.2');
    $rewards = new RewardService($db);
    $same = $token();
    equals($rewards->redeem($f['alice'], $f['reward'], $same), $rewards->redeem($f['alice'], $f['reward'], $same));
    equals(100, (new PointsLedger($db))->balance($f['alice']));
});

test('cancelling refunds points and stock only once', function () use ($token): void {
    $db = reset_database();
    $f = fixtures($db);
    (new ClaimService($db))->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    $rewards = new RewardService($db);
    $rewards->redeem($f['alice'], $f['reward'], $token());
    $id = (int) $db->value('SELECT id FROM redemptions');
    $rewards->resolve($id, $f['owner'], false, 'Damaged item');
    refused(fn () => $rewards->resolve($id, $f['owner'], false, 'Again'), 'already closed');
    equals(100, (new PointsLedger($db))->balance($f['alice']));
    equals(3, (int) $db->value('SELECT stock FROM rewards'));
});

test('simultaneous redemptions cannot overspend a balance', function () use ($token): void {
    $db = reset_database();
    $f = fixtures($db);
    (new ClaimService($db))->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    // Each request is for a different reward, so only the customer lock can
    // stop two of them reading the same balance.
    $jobs = [];
    $rewards = new RewardService($db);
    for ($i = 0; $i < 10; $i++) {
        $reward = $rewards->save(null, "Mug $i", '', 100, 3, true);
        $jobs[] = ['redeem', (string) $f['alice'], (string) $reward, $token()];
    }
    $results = array_count_values(in_parallel($jobs));
    equals(1, $results['redeemed'] ?? 0, json_encode($results));
    equals(9, $results['refused'] ?? 0, json_encode($results));
    equals(0, (new PointsLedger($db))->balance($f['alice']));
});

test('the last item in stock goes to only one customer', function () use ($token): void {
    $db = reset_database();
    $f = fixtures($db);
    (new RewardService($db))->save($f['reward'], 'Mug', '', 100, 1, true);
    $jobs = [];
    for ($i = 0; $i < 8; $i++) {
        $id = $f['user']('customer', "buyer$i@test.local");
        (new PointsLedger($db))->add($id, 100, 'adjustment', 'test');
        $jobs[] = ['redeem', (string) $id, (string) $f['reward'], $token()];
    }
    $results = array_count_values(in_parallel($jobs));
    equals(1, $results['redeemed'] ?? 0, json_encode($results));
    // The rest must get a clean refusal, not a database error.
    equals(7, $results['refused'] ?? 0, json_encode($results));
    equals(0, (int) $db->value('SELECT stock FROM rewards'));
});

test('an old owner form cannot overwrite stock changed by a redemption', function () use ($token): void {
    $db = reset_database();
    $f = fixtures($db);
    (new ClaimService($db))->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    $rewards = new RewardService($db);
    $rewards->redeem($f['alice'], $f['reward'], $token());
    refused(fn () => $rewards->save($f['reward'], 'Mug', 'New text', 100, 3, true, 3), 'Stock changed');
    equals(2, (int) $db->value('SELECT stock FROM rewards'));
    $rewards->save($f['reward'], 'Mug', 'New text', 100, 10, true, 2);
    equals(10, (int) $db->value('SELECT stock FROM rewards'));
});

test('manual adjustments need a reason and cannot go below zero', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $ledger = new PointsLedger($db);
    refused(fn () => $ledger->adjust($f['alice'], 50, '', $f['owner']), 'reason');
    refused(fn () => $ledger->adjust($f['alice'], -1, 'Correction', $f['owner']), 'negative');
    $ledger->adjust($f['alice'], 50, 'Goodwill', $f['owner']);
    equals(50, $ledger->balance($f['alice']));
});

test('tiers follow points earned from boxes, not the balance', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $ledger = new PointsLedger($db);
    equals('Bronze', $ledger->tier($f['alice'])['name']);
    $ledger->add($f['alice'], 500, 'claim', 'test');
    $ledger->add($f['alice'], -400, 'redemption', 'test');
    $tier = $ledger->tier($f['alice']);
    equals('Silver', $tier['name']);
    equals(1000, $tier['needed']);
});

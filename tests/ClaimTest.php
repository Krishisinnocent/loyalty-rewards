<?php
declare(strict_types=1);

use App\Services\BatchService;
use App\Services\ClaimService;
use App\Services\PointsLedger;
use App\Support\Config;

test('a valid code credits the product points once', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $result = (new ClaimService($db))->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    equals('approved', $result['status']);
    equals(100, (new PointsLedger($db))->balance($f['alice']));
});

test('the same customer cannot reuse a code', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $claims = new ClaimService($db);
    $claims->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    refused(fn () => $claims->claim($f['alice'], $f['codes'][0], '10.0.0.2'), 'already used');
    equals(100, (new PointsLedger($db))->balance($f['alice']));
});

test('another customer cannot use a claimed code', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $claims = new ClaimService($db);
    $claims->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    refused(fn () => $claims->claim($f['bob'], $f['codes'][0], '10.0.0.3'), 'cannot be redeemed');
    equals(0, (new PointsLedger($db))->balance($f['bob']));
    equals('already_used', $db->value('SELECT outcome FROM claim_attempts ORDER BY id DESC LIMIT 1'));
});

test('the database itself rejects a second claim row for one code', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    (new ClaimService($db))->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    $row = $db->one('SELECT code_id FROM claims');
    try {
        $db->run(
            "INSERT INTO claims (code_id, user_id, points, status, ip_address) VALUES (?, ?, 100, 'approved', 'x')",
            [$row['code_id'], $f['bob']]
        );
    } catch (PDOException $error) {
        equals(1062, (int) $error->errorInfo[1]);
        return;
    }
    check(false, 'Duplicate claim was inserted');
});

test('codes from a draft batch are refused until activation', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $batches = new BatchService($db);
    $draft = $batches->create($f['product'], 1, date('Y-m-d', strtotime('+5 days')), $f['owner']);
    $claims = new ClaimService($db);
    refused(fn () => $claims->claim($f['alice'], $draft['codes'][0], '10.0.0.2'), 'cannot be redeemed');
    $batches->activate($draft['id']);
    equals('approved', $claims->claim($f['alice'], $draft['codes'][0], '10.0.0.2')['status']);
});

test('voiding a batch blocks its unused codes only', function (): void {
    $db = reset_database();
    $f = fixtures($db, 3);
    $claims = new ClaimService($db);
    $claims->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    equals(2, (new BatchService($db))->void($f['batch'], 'Stolen'));
    refused(fn () => $claims->claim($f['bob'], $f['codes'][1], '10.0.0.3'), 'cannot be redeemed');
    equals(100, (new PointsLedger($db))->balance($f['alice']), 'Earlier points stay.');
});

test('a single voided code is refused', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $batches = new BatchService($db);
    $found = $batches->lookup($f['codes'][0]);
    $batches->voidCode((int) $found['id']);
    refused(fn () => (new ClaimService($db))->claim($f['alice'], $f['codes'][0], '10.0.0.2'), 'cannot be redeemed');
});

test('expired codes are refused', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $db->run('UPDATE batches SET expires_on = CURDATE() - INTERVAL 1 DAY');
    refused(fn () => (new ClaimService($db))->claim($f['alice'], $f['codes'][0], '10.0.0.2'), 'expired');
});

test('five wrong codes lock the account, even for a correct code', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $claims = new ClaimService($db);
    for ($i = 0; $i < 5; $i++) {
        refused(fn () => $claims->claim($f['alice'], 'AAAA-BBBB-CCC' . ($i + 2), '10.0.0.2'), 'cannot be redeemed');
    }
    refused(fn () => $claims->claim($f['alice'], $f['codes'][0], '10.0.0.2'), 'Too many wrong codes');
    equals('unused', $db->value('SELECT status FROM codes ORDER BY id LIMIT 1'));
});

test('the lockout ends after the window passes', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $claims = new ClaimService($db);
    for ($i = 0; $i < 5; $i++) {
        refused(fn () => $claims->claim($f['alice'], 'bad', '10.0.0.2'), '12 letters');
    }
    $db->run('UPDATE claim_attempts SET created_at = created_at - INTERVAL 16 MINUTE');
    equals('approved', $claims->claim($f['alice'], $f['codes'][0], '10.0.0.2')['status']);
});

test('one network guessing from many accounts is locked', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    Config::set('IP_MAX_FAILED_ATTEMPTS', '3');
    $claims = new ClaimService($db);
    for ($i = 0; $i < 3; $i++) {
        refused(fn () => $claims->claim($f['alice'], 'bad', '10.9.9.9'), '12 letters');
    }
    refused(fn () => $claims->claim($f['bob'], $f['codes'][0], '10.9.9.9'), 'Too many wrong codes');
});

test('a correct code after several wrong ones is held for review', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $claims = new ClaimService($db);
    for ($i = 0; $i < 3; $i++) {
        refused(fn () => $claims->claim($f['alice'], 'bad', '10.0.0.2'), '12 letters');
    }
    equals('pending', $claims->claim($f['alice'], $f['codes'][0], '10.0.0.2')['status']);
    equals(0, (new PointsLedger($db))->balance($f['alice']));
});

test('the sixth box in a day is held for review', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $claims = new ClaimService($db);
    for ($i = 0; $i < 5; $i++) {
        equals('approved', $claims->claim($f['alice'], $f['codes'][$i], '10.0.0.2')['status']);
    }
    equals('pending', $claims->claim($f['alice'], $f['codes'][5], '10.0.0.2')['status']);
    equals(500, (new PointsLedger($db))->balance($f['alice']));
});

test('the daily maximum refuses a claim and leaves the code unused', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    Config::set('MAX_CLAIMS_PER_DAY', '2');
    $claims = new ClaimService($db);
    $claims->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    $claims->claim($f['alice'], $f['codes'][1], '10.0.0.2');
    refused(fn () => $claims->claim($f['alice'], $f['codes'][2], '10.0.0.2'), 'limit');
    equals('approved', $claims->claim($f['bob'], $f['codes'][2], '10.0.0.3')['status']);
});

test('a third account on the same network is held for review', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $carol = $f['user']('customer', 'carol@test.local');
    $claims = new ClaimService($db);
    equals('approved', $claims->claim($f['alice'], $f['codes'][0], '10.5.5.5')['status']);
    equals('approved', $claims->claim($f['bob'], $f['codes'][1], '10.5.5.5')['status']);
    equals('pending', $claims->claim($carol, $f['codes'][2], '10.5.5.5')['status']);
});

test('blocked customers and the owner cannot claim', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $db->run("UPDATE users SET status = 'blocked' WHERE id = ?", [$f['alice']]);
    $claims = new ClaimService($db);
    refused(fn () => $claims->claim($f['alice'], $f['codes'][0], '10.0.0.2'), 'cannot claim');
    refused(fn () => $claims->claim($f['owner'], $f['codes'][0], '10.0.0.2'), 'cannot claim');
});

test('approving a held claim credits points exactly once', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    Config::set('REVIEW_AFTER_CLAIMS_PER_DAY', '0');
    $claims = new ClaimService($db);
    $claims->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    $id = (int) $db->value('SELECT id FROM claims');
    $claims->review($id, $f['owner'], true, '');
    refused(fn () => $claims->review($id, $f['owner'], true, ''), 'already been reviewed');
    equals(100, (new PointsLedger($db))->balance($f['alice']));
});

test('rejecting a held claim needs a reason and kills the code', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    Config::set('REVIEW_AFTER_CLAIMS_PER_DAY', '0');
    $claims = new ClaimService($db);
    $claims->claim($f['alice'], $f['codes'][0], '10.0.0.2');
    $id = (int) $db->value('SELECT id FROM claims');
    refused(fn () => $claims->review($id, $f['owner'], false, '  '), 'reason');
    $claims->review($id, $f['owner'], false, 'Photo shows sealed stock');
    equals(0, (new PointsLedger($db))->balance($f['alice']));
    equals('void', $db->value('SELECT status FROM codes ORDER BY id LIMIT 1'));
});

test('20 simultaneous claims of one code give exactly one success', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $jobs = [];
    for ($i = 0; $i < 20; $i++) {
        $id = $f['user']('customer', "racer$i@test.local");
        $jobs[] = ['claim', (string) $id, $f['codes'][0], "10.1.0.$i"];
    }
    $results = array_count_values(in_parallel($jobs));
    equals(1, $results['approved'] ?? 0, json_encode($results));
    equals(19, $results['refused'] ?? 0, json_encode($results));
    equals(1, (int) $db->value('SELECT COUNT(*) FROM claims'));
    equals(100, (int) $db->value('SELECT SUM(delta) FROM points_ledger'));
});

test('parallel wrong guesses cannot slip past the lockout', function (): void {
    $db = reset_database();
    $f = fixtures($db);
    $jobs = [];
    for ($i = 0; $i < 15; $i++) {
        $jobs[] = ['claim', (string) $f['alice'], 'AAAA-BBBB-CCCC', '10.2.0.1'];
    }
    in_parallel($jobs);
    equals(5, (int) $db->value("SELECT COUNT(*) FROM claim_attempts WHERE outcome = 'not_found'"));
    equals(10, (int) $db->value("SELECT COUNT(*) FROM claim_attempts WHERE outcome = 'rate_limited'"));
});

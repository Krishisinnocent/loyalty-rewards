<?php
/** Demo data. Everything is created through the same services the app uses. */
declare(strict_types=1);

use App\Services\BatchService;
use App\Services\ClaimService;
use App\Services\ProductService;
use App\Services\RewardService;
use App\Support\Database;
use App\Support\DomainException;

function create_owner(Database $db, string $password): int
{
    return $db->insert(
        "INSERT INTO users (role, name, email, password_hash, signup_ip) VALUES ('owner', ?, ?, ?, '127.0.0.1')",
        ['Factory Owner', 'owner@boxpoints.test', password_hash($password, PASSWORD_DEFAULT)]
    );
}

/** Moves a claim into the past so the dashboard has history to show. */
function backdate_claim(Database $db, int $claimId, int $daysAgo): void
{
    $when = date('Y-m-d H:i:s', strtotime("-$daysAgo days -" . random_int(1, 300) . ' minutes'));
    $db->run('UPDATE claims SET created_at = ? WHERE id = ?', [$when, $claimId]);
    $db->run('UPDATE codes k JOIN claims c ON c.code_id = k.id SET k.claimed_at = ? WHERE c.id = ?', [$when, $claimId]);
    $db->run('UPDATE points_ledger SET created_at = ? WHERE claim_id = ?', [$when, $claimId]);
    $db->run('UPDATE claim_attempts SET created_at = ? ORDER BY id DESC LIMIT 1', [$when]);
}

/** @return string Text describing the demo logins and codes. */
function seed_demo(Database $db, int $ownerId, string $customerPassword): string
{
    $batches = new BatchService($db);
    $claims = new ClaimService($db);
    $rewards = new RewardService($db);
    $products = new ProductService($db);

    $customers = [];
    foreach ([
        ['Asha Patel', 'asha@boxpoints.test', '9000000001', '203.0.113.11'],
        ['Ravi Shah', 'ravi@boxpoints.test', '9000000002', '203.0.113.12'],
        ['Meera Iyer', 'meera@boxpoints.test', '9000000003', '203.0.113.13'],
        ['Karan Mehta', 'karan@boxpoints.test', '9000000004', '203.0.113.14'],
    ] as [$name, $email, $phone, $ip]) {
        $id = $db->insert(
            'INSERT INTO users (name, email, phone, password_hash, signup_ip, created_at)
             VALUES (?, ?, ?, ?, ?, NOW() - INTERVAL 30 DAY)',
            [$name, $email, $phone, password_hash($customerPassword, PASSWORD_DEFAULT), $ip]
        );
        $customers[$email] = ['id' => $id, 'ip' => $ip];
    }

    $expiry = date('Y-m-d', strtotime('+1 year'));
    $pool = [];
    foreach ([
        ['Steel lunch box', 'LB-01', 50],
        ['Insulated water bottle', 'WB-02', 40],
        ['Glass storage set', 'GS-03', 120],
        ['Spice container set', 'SC-04', 80],
    ] as [$name, $sku, $points]) {
        $productId = $products->save(null, $name, $sku, $points, true);
        $batch = $batches->create($productId, 30, $expiry, $ownerId);
        $batches->activate($batch['id']);
        $pool[$sku] = $batch['codes'];
    }

    $rewards->save(null, 'Cotton kitchen towel set', 'Pack of four towels.', 150, 40, true);
    $rewards->save(null, 'Steel tumbler pair', 'Two 350 ml tumblers.', 300, 25, true);
    $rewards->save(null, 'Shopping voucher, ₹250', 'Use at the factory outlet.', 600, 20, true);
    $rewards->save(null, 'Cookware set', 'Three-piece induction-ready set.', 2000, 5, true);

    // History: [customer, product, days ago]
    $history = [
        ['asha', 'GS-03', 13], ['asha', 'LB-01', 12], ['ravi', 'WB-02', 11], ['asha', 'SC-04', 10],
        ['meera', 'LB-01', 9], ['asha', 'GS-03', 8], ['ravi', 'LB-01', 7], ['ravi', 'SC-04', 6],
        ['asha', 'WB-02', 6], ['meera', 'GS-03', 5], ['asha', 'GS-03', 4], ['ravi', 'WB-02', 4],
        ['asha', 'SC-04', 3], ['meera', 'WB-02', 3], ['ravi', 'GS-03', 2], ['asha', 'LB-01', 2],
    ];
    foreach ($history as [$who, $sku, $daysAgo]) {
        $c = $customers["$who@boxpoints.test"];
        $claims->claim($c['id'], array_pop($pool[$sku]), $c['ip']);
        backdate_claim($db, (int) $db->value('SELECT MAX(id) FROM claims'), $daysAgo);
    }

    // A code that is already taken, listed in demo-codes.txt for testing reuse.
    $takenCode = array_pop($pool['LB-01']);
    $claims->claim($customers['ravi@boxpoints.test']['id'], $takenCode, $customers['ravi@boxpoints.test']['ip']);
    backdate_claim($db, (int) $db->value('SELECT MAX(id) FROM claims'), 1);

    // Meera scans seven boxes today: the sixth and seventh are held for review.
    $meera = $customers['meera@boxpoints.test'];
    foreach (['LB-01', 'LB-01', 'WB-02', 'WB-02', 'SC-04', 'SC-04', 'GS-03'] as $sku) {
        $claims->claim($meera['id'], array_pop($pool[$sku]), $meera['ip']);
    }

    // A fourth account guesses codes, so the security screen has something to show.
    foreach (['AAAA-BBBB-CCCC', '2222-3333-4444', 'HELLO', 'ZZZZ-YYYY-XXXX', 'QQQQ-RRRR-SSSS', '5555-6666-7777'] as $guess) {
        try {
            $claims->claim($customers['karan@boxpoints.test']['id'], $guess, '198.51.100.77');
        } catch (DomainException $expected) {
        }
    }

    // One reward waiting for the owner to hand over.
    $towels = (int) $db->value("SELECT id FROM rewards WHERE points_cost = 150");
    $rewards->redeem($customers['asha@boxpoints.test']['id'], $towels, bin2hex(random_bytes(16)));

    // Special batches for testing refusals.
    $anyProduct = (int) $db->value("SELECT id FROM products WHERE sku = 'LB-01'");
    $draft = $batches->create($anyProduct, 5, $expiry, $ownerId);
    $void = $batches->create($anyProduct, 5, $expiry, $ownerId);
    $batches->activate($void['id']);
    $batches->void($void['id'], 'Cartons reported missing in transit');
    $old = $batches->create($anyProduct, 5, $expiry, $ownerId);
    $batches->activate($old['id']);
    $db->run('UPDATE batches SET expires_on = CURDATE() - INTERVAL 1 DAY WHERE id = ?', [$old['id']]);

    $text = "\nCustomer logins (password for all: $customerPassword):\n";
    foreach (array_keys($customers) as $email) {
        $text .= "  $email\n";
    }
    $text .= "  (karan@ is locked out of claiming for 15 minutes after setup, to demonstrate the limit)\n";
    $codes = "DEMO BOX CODES (local testing only)\n\nValid, unused:\n";
    foreach ($pool as $sku => $list) {
        foreach (array_slice($list, 0, 5) as $code) {
            $codes .= "  $code   $sku\n";
        }
    }
    $codes .= "\nShould be refused:\n";
    $codes .= "  $takenCode   already claimed by another customer\n";
    $codes .= "  {$draft['codes'][0]}   batch not activated yet\n";
    $codes .= "  {$void['codes'][0]}   batch voided\n";
    $codes .= "  {$old['codes'][0]}   expired\n";
    file_put_contents(BASE_PATH . '/storage/demo-codes.txt', $codes);

    return $text . "\nBox codes to try are in storage/demo-codes.txt\n";
}

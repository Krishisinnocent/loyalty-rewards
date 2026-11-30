<?php
/**
 * Creates the database, tables and (optionally) demo data.
 *
 *   php database/setup.php --demo           first-time setup with demo data
 *   php database/setup.php --demo --fresh   delete everything and start again
 *   php database/setup.php                  empty system with only the owner
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$root = dirname(__DIR__);
$envFile = $root . '/.env';

// 1. Create .env from the example, replacing placeholders with random secrets.
if (!is_file($envFile)) {
    $env = file_get_contents($root . '/.env.example');
    $random = static function (string $prefix): string {
        $alphabet = '23456789ABCDEFGHJKMNPQRSTUVWXYZ';
        $out = '';
        for ($i = 0; $i < 8; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }
        return $prefix . '-' . substr($out, 0, 4) . '-' . substr($out, 4);
    };
    $env = str_replace(
        ['APP_KEY=change-me', 'DEMO_OWNER_PASSWORD=change-me', 'DEMO_CUSTOMER_PASSWORD=change-me'],
        [
            'APP_KEY=' . bin2hex(random_bytes(32)),
            'DEMO_OWNER_PASSWORD=' . $random('Owner'),
            'DEMO_CUSTOMER_PASSWORD=' . $random('Cust'),
        ],
        $env
    );
    file_put_contents($envFile, $env);
    echo "Created .env with a new secret key and demo passwords.\n";
}

require $root . '/src/bootstrap.php';

use App\Support\Config;
use App\Support\Database;

$withDemo = in_array('--demo', $argv, true);
$fresh = in_array('--fresh', $argv, true);
$name = Config::get('DB_NAME', 'loyalty_rewards');
if (preg_match('/^[A-Za-z0-9_]+$/D', $name) !== 1) {
    fwrite(STDERR, "DB_NAME may only contain letters, numbers and underscores.\n");
    exit(1);
}

try {
    Config::appKey();
    $server = Database::connect('');
    if ($fresh) {
        $server->pdo()->exec("DROP DATABASE IF EXISTS `$name`");
    }
    $server->pdo()->exec(
        "CREATE DATABASE IF NOT EXISTS `$name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
    );
    $db = Database::connect($name);
    require $root . '/database/lib.php';
    load_schema($db);
    echo "Database '$name' is ready.\n";

    if ((int) $db->value('SELECT COUNT(*) FROM users') > 0) {
        echo "Data already exists, so nothing was changed. Use --fresh to reset.\n";
        exit(0);
    }

    $ownerPassword = Config::get('DEMO_OWNER_PASSWORD');
    $customerPassword = Config::get('DEMO_CUSTOMER_PASSWORD');
    if (strlen($ownerPassword) < 8 || $ownerPassword === 'change-me'
        || ($withDemo && (strlen($customerPassword) < 8 || $customerPassword === 'change-me'))) {
        fwrite(STDERR, "Set DEMO_OWNER_PASSWORD and DEMO_CUSTOMER_PASSWORD (8+ characters) in .env.\n");
        exit(1);
    }

    require $root . '/database/seed.php';
    $ownerId = create_owner($db, $ownerPassword);
    $notes = "Owner login:\n  owner@boxpoints.test  /  $ownerPassword\n";

    if ($withDemo) {
        $notes .= seed_demo($db, $ownerId, $customerPassword);
    }
    file_put_contents($root . '/storage/demo-accounts.txt', $notes);
    echo "\n$notes\nSaved to storage/demo-accounts.txt\n";
    echo "Now run start.bat and open " . Config::get('APP_URL', 'http://localhost:8080') . "\n";
} catch (\PDOException $error) {
    fwrite(STDERR, "Database error: " . $error->getMessage() . "\n");
    fwrite(STDERR, "Is MySQL running in the XAMPP Control Panel? Check DB_* values in .env.\n");
    exit(1);
} catch (\RuntimeException $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(1);
}

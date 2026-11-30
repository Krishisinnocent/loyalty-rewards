<?php
declare(strict_types=1);

use App\Services\AuthService;
use App\Support\Config;

test('registration hashes the password and signs in', function (): void {
    $db = reset_database();
    $auth = new AuthService($db);
    $id = $auth->register('Nina', 'Nina@Example.com', '+91 98765-43210', 'long-password', '10.0.0.2');
    $row = $db->one('SELECT * FROM users WHERE id = ?', [$id]);
    equals('customer', $row['role']);
    equals('9876543210', $row['phone']);
    check($row['password_hash'] !== 'long-password');
    equals($id, (int) $auth->attempt('nina@example.com', 'long-password', '10.0.0.2')['id']);
});

test('one mobile number or email means one account', function (): void {
    $db = reset_database();
    $auth = new AuthService($db);
    $auth->register('Nina', 'nina@example.com', '9876543210', 'long-password', '10.0.0.2');
    refused(fn () => $auth->register('N2', 'nina@example.com', '9876543211', 'long-password', '10.0.0.2'), 'already exists');
    refused(fn () => $auth->register('N3', 'other@example.com', '09876543210', 'long-password', '10.0.0.2'), 'already exists');
});

test('invalid sign-up details are refused', function (): void {
    $auth = new AuthService(reset_database());
    refused(fn () => $auth->register('Nina', 'not-an-email', '9876543210', 'long-password', 'ip'), 'email');
    refused(fn () => $auth->register('Nina', 'a@b.com', '12345', 'long-password', 'ip'), 'mobile');
    refused(fn () => $auth->register('Nina', 'a@b.com', '9876543210', 'short', 'ip'), 'password');
});

test('sign-ups per network are limited', function (): void {
    $db = reset_database();
    Config::set('MAX_SIGNUPS_PER_IP_PER_DAY', '1');
    $auth = new AuthService($db);
    $auth->register('Nina', 'a@b.com', '9876543210', 'long-password', '10.0.0.2');
    refused(fn () => $auth->register('Omar', 'c@d.com', '9876543211', 'long-password', '10.0.0.2'), 'Too many new accounts');
});

test('repeated wrong passwords are throttled', function (): void {
    $db = reset_database();
    $auth = new AuthService($db);
    $auth->register('Nina', 'a@b.com', '9876543210', 'long-password', '10.0.0.2');
    for ($i = 0; $i < 5; $i++) {
        refused(fn () => $auth->attempt('a@b.com', 'wrong-password', '10.0.0.2'), 'incorrect');
    }
    refused(fn () => $auth->attempt('a@b.com', 'long-password', '10.0.0.2'), 'Too many');
});

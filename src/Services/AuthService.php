<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Support\Database;
use App\Support\DomainException;

/** Customer sign-up and sign-in with basic abuse limits. */
final class AuthService
{
    private const LOGIN_WINDOW_MINUTES = 15;
    private const LOGIN_MAX_PER_ACCOUNT = 5;
    private const LOGIN_MAX_PER_IP = 20;

    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function register(string $name, string $email, string $phone, string $password, string $ip): int
    {
        $name = trim($name);
        $email = strtolower(trim($email));
        $phone = self::normalizePhone($phone);

        if (mb_strlen($name) < 2 || mb_strlen($name) > 80) {
            throw new DomainException('Enter your name (2 to 80 characters).');
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 190) {
            throw new DomainException('Enter a valid email address.');
        }
        if ($phone === null) {
            throw new DomainException('Enter a 10-digit Indian mobile number.');
        }
        // bcrypt ignores anything after 72 bytes, so refuse longer passwords.
        if (strlen($password) < 8 || strlen($password) > 72) {
            throw new DomainException('Use a password of 8 to 72 characters.');
        }
        $recent = (int) $this->db->value(
            "SELECT COUNT(*) FROM users WHERE signup_ip = ? AND role = 'customer'
             AND created_at > NOW() - INTERVAL 1 DAY",
            [$ip]
        );
        if ($recent >= Config::int('MAX_SIGNUPS_PER_IP_PER_DAY', 10)) {
            throw new DomainException('Too many new accounts from this network today. Try again tomorrow.');
        }
        try {
            return $this->db->insert(
                'INSERT INTO users (name, email, phone, password_hash, signup_ip) VALUES (?, ?, ?, ?, ?)',
                [$name, $email, $phone, password_hash($password, PASSWORD_DEFAULT), $ip]
            );
        } catch (\PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('An account with this email or mobile number already exists. Sign in instead.');
            }
            throw $error;
        }
    }

    /** @return array<string,mixed> The signed-in user. */
    public function attempt(string $email, string $password, string $ip): array
    {
        $email = mb_substr(strtolower(trim($email)), 0, 190);
        $window = 'created_at > NOW() - INTERVAL ' . self::LOGIN_WINDOW_MINUTES . ' MINUTE';
        $perAccount = (int) $this->db->value(
            "SELECT COUNT(*) FROM login_attempts WHERE email = ? AND ip_address = ? AND $window",
            [$email, $ip]
        );
        $perIp = (int) $this->db->value(
            "SELECT COUNT(*) FROM login_attempts WHERE ip_address = ? AND $window",
            [$ip]
        );
        if ($perAccount >= self::LOGIN_MAX_PER_ACCOUNT || $perIp >= self::LOGIN_MAX_PER_IP) {
            throw new DomainException('Too many sign-in attempts. Wait 15 minutes, then try again.');
        }

        $user = $this->db->one('SELECT * FROM users WHERE email = ?', [$email]);
        // Do the same slow hashing work when there is no such user, so the
        // response time does not reveal which emails are registered.
        if ($user === null) {
            password_hash($password, PASSWORD_DEFAULT);
        }
        if ($user === null || !password_verify($password, $user['password_hash'])) {
            $this->db->run('INSERT INTO login_attempts (email, ip_address) VALUES (?, ?)', [$email, $ip]);
            throw new DomainException('Email or password is incorrect.');
        }
        if ($user['status'] !== 'active') {
            throw new DomainException('This account is blocked. Contact the factory.');
        }
        $this->db->run('DELETE FROM login_attempts WHERE email = ? AND ip_address = ?', [$email, $ip]);
        return $user;
    }

    /** Accepts "98765 43210" or "+91-9876543210" and returns 10 digits. */
    public static function normalizePhone(string $input): ?string
    {
        $digits = preg_replace('/[\s\-()]+/', '', $input) ?? '';
        $digits = preg_replace('/^(\+91|91(?=\d{10}$)|0(?=\d{10}$))/', '', $digits) ?? '';
        return preg_match('/^[6-9]\d{9}$/D', $digits) === 1 ? $digits : null;
    }
}

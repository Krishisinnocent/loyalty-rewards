<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Config;
use App\Support\Database;
use App\Support\DomainException;

/**
 * Turns a box code into points. All fraud rules live here.
 */
final class ClaimService
{
    /** Outcomes that count towards a temporary lockout. */
    private const FAILURES = "'bad_format','not_found','already_used','void','not_active','expired'";

    /** This many recent wrong codes sends a later correct one to review. */
    private const SUSPICIOUS_FAILURES = 3;

    // One message for several causes, so a guesser learns nothing from it.
    private const REFUSED = 'This code cannot be redeemed. Check the characters, or contact the factory with your box.';

    private Database $db;
    private PointsLedger $ledger;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->ledger = new PointsLedger($db);
    }

    /**
     * @return array{status:string,points:int,product:string}
     * @throws DomainException with a message for the customer
     */
    public function claim(int $userId, string $input, string $ip): array
    {
        // Refusals are returned (not thrown) inside the transaction so that the
        // attempt record is committed and counts towards rate limiting.
        $result = $this->db->transaction(function (Database $db) use ($userId, $input, $ip): array {
            // Locking the user row makes this customer's claims run one at a time.
            $user = $db->one(
                "SELECT status FROM users WHERE id = ? AND role = 'customer' FOR UPDATE",
                [$userId]
            );
            if ($user === null || $user['status'] !== 'active') {
                return ['error' => 'This account cannot claim codes.'];
            }

            $code = CodeGenerator::normalize($input);
            $hint = $code === null ? null : substr($code, -4);

            // 1. Rate limit before looking anything up.
            $userFailures = $this->recentFailures('user_id', $userId);
            $ipFailures = $this->recentFailures('ip_address', $ip);
            if ($userFailures >= Config::int('MAX_FAILED_ATTEMPTS', 5)
                || $ipFailures >= Config::int('IP_MAX_FAILED_ATTEMPTS', 20)) {
                $this->logAttempt($userId, $ip, $hint, 'rate_limited');
                return ['error' => sprintf(
                    'Too many wrong codes. Wait %d minutes, then try again.',
                    Config::int('LOCKOUT_MINUTES', 15)
                )];
            }

            if ($code === null) {
                $this->logAttempt($userId, $ip, null, 'bad_format');
                return ['error' => 'A code has 12 letters and numbers, like ABCD-EFGH-JKMN. It never uses 0, 1, O, I or L.'];
            }

            // 2. Find the code. Lock order is batch, then code (same as voiding a batch).
            $found = $db->one('SELECT id, batch_id FROM codes WHERE code_hash = ?', [CodeGenerator::hash($code)]);
            if ($found === null) {
                return $this->refuse($userId, $ip, $hint, 'not_found', self::REFUSED);
            }
            $batch = $db->one(
                'SELECT status, expires_on, product_id, batch_no FROM batches WHERE id = ? LOCK IN SHARE MODE',
                [$found['batch_id']]
            );
            $row = $db->one('SELECT status, claimed_by FROM codes WHERE id = ? FOR UPDATE', [$found['id']]);

            if ($row['status'] === 'claimed') {
                if ((int) $row['claimed_by'] === $userId) {
                    $this->logAttempt($userId, $ip, $hint, 'own_repeat');
                    return ['error' => 'You have already used this code. See it in your history.'];
                }
                return $this->refuse($userId, $ip, $hint, 'already_used', self::REFUSED);
            }
            if ($row['status'] === 'void' || $batch['status'] === 'voided') {
                return $this->refuse($userId, $ip, $hint, 'void', self::REFUSED);
            }
            if ($batch['status'] !== 'active') {
                return $this->refuse($userId, $ip, $hint, 'not_active', self::REFUSED);
            }
            if ($batch['expires_on'] < date('Y-m-d')) {
                return $this->refuse($userId, $ip, $hint, 'expired', 'This code expired on ' . date('j M Y', strtotime($batch['expires_on'])) . '.');
            }

            // 3. Volume limits.
            $claimsToday = (int) $db->value(
                'SELECT COUNT(*) FROM claims WHERE user_id = ? AND created_at > NOW() - INTERVAL 1 DAY',
                [$userId]
            );
            if ($claimsToday >= Config::int('MAX_CLAIMS_PER_DAY', 20)) {
                $this->logAttempt($userId, $ip, $hint, 'daily_limit');
                return ['error' => 'You have reached the limit of boxes for 24 hours. Your code is still unused, so try again tomorrow.'];
            }

            // 4. Suspicious patterns do not block; they hold the points for the owner.
            $flags = [];
            $reviewAfter = Config::int('REVIEW_AFTER_CLAIMS_PER_DAY', 5);
            if ($claimsToday >= $reviewAfter) {
                $flags[] = "More than $reviewAfter boxes in 24 hours";
            }
            $otherAccounts = (int) $db->value(
                'SELECT COUNT(DISTINCT user_id) FROM claims
                 WHERE ip_address = ? AND user_id <> ? AND created_at > NOW() - INTERVAL 1 DAY',
                [$ip, $userId]
            );
            if ($otherAccounts + 1 >= Config::int('REVIEW_ACCOUNTS_PER_IP', 3)) {
                $flags[] = ($otherAccounts + 1) . ' accounts claiming from one network';
            }
            if ($userFailures >= self::SUSPICIOUS_FAILURES) {
                $flags[] = "$userFailures wrong codes just before this one";
            }
            $status = $flags === [] ? 'approved' : 'pending';

            // 5. Consume the code and record the claim.
            $changed = $db->run(
                "UPDATE codes SET status = 'claimed', claimed_by = ?, claimed_at = NOW()
                 WHERE id = ? AND status = 'unused'",
                [$userId, $found['id']]
            )->rowCount();
            if ($changed !== 1) {
                return $this->refuse($userId, $ip, $hint, 'already_used', self::REFUSED);
            }

            $product = $db->one('SELECT name, points_per_box FROM products WHERE id = ?', [$batch['product_id']]);
            $points = (int) $product['points_per_box'];
            $claimId = $db->insert(
                'INSERT INTO claims (code_id, user_id, points, status, flag_reason, ip_address)
                 VALUES (?, ?, ?, ?, ?, ?)',
                [$found['id'], $userId, $points, $status, $flags === [] ? null : implode('; ', $flags), $ip]
            );
            if ($status === 'approved') {
                $this->ledger->add($userId, $points, 'claim', 'Claimed: ' . $product['name'], $claimId);
            }
            $this->logAttempt($userId, $ip, $hint, $status);

            return ['status' => $status, 'points' => $points, 'product' => $product['name']];
        });

        if (isset($result['error'])) {
            throw new DomainException($result['error']);
        }
        return $result;
    }

    /** The owner decides on a held claim. */
    public function review(int $claimId, int $ownerId, bool $approve, string $note): void
    {
        $note = trim($note);
        if (!$approve && $note === '') {
            throw new DomainException('Give a reason when rejecting a claim.');
        }
        $this->db->transaction(function (Database $db) use ($claimId, $ownerId, $approve, $note): void {
            $owned = $db->one('SELECT user_id FROM claims WHERE id = ?', [$claimId]);
            if ($owned === null) {
                throw new DomainException('Claim not found.');
            }
            // Same lock order as claim(): customer first.
            $user = $db->one('SELECT status FROM users WHERE id = ? FOR UPDATE', [$owned['user_id']]);
            // Lock only the claim, so reviews do not block batches or products.
            $claim = $db->one('SELECT * FROM claims WHERE id = ? FOR UPDATE', [$claimId]);
            if ($claim['status'] !== 'pending') {
                throw new DomainException('This claim has already been reviewed.');
            }
            if ($approve && $user['status'] !== 'active') {
                throw new DomainException('Unblock the customer before approving their claim.');
            }
            $db->run(
                'UPDATE claims SET status = ?, reviewed_by = ?, reviewed_at = NOW(), review_note = ? WHERE id = ?',
                [$approve ? 'approved' : 'rejected', $ownerId, mb_substr($note, 0, 255), $claimId]
            );
            if ($approve) {
                $productName = $db->value(
                    'SELECT p.name FROM codes k
                     JOIN batches b ON b.id = k.batch_id
                     JOIN products p ON p.id = b.product_id
                     WHERE k.id = ?',
                    [$claim['code_id']]
                );
                $this->ledger->add(
                    (int) $claim['user_id'],
                    (int) $claim['points'],
                    'claim',
                    'Claimed: ' . $productName . ' (approved after review)',
                    $claimId,
                    null,
                    $ownerId
                );
            } else {
                // A rejected code stays unusable.
                $db->run("UPDATE codes SET status = 'void' WHERE id = ?", [$claim['code_id']]);
            }
        });
    }

    private function recentFailures(string $column, $value): int
    {
        // $column is chosen by this class, never by the user.
        return (int) $this->db->value(
            "SELECT COUNT(*) FROM claim_attempts
             WHERE $column = ? AND outcome IN (" . self::FAILURES . ")
               AND created_at > NOW() - INTERVAL " . Config::int('LOCKOUT_MINUTES', 15) . ' MINUTE',
            [$value]
        );
    }

    private function logAttempt(int $userId, string $ip, ?string $hint, string $outcome): void
    {
        $this->db->run(
            'INSERT INTO claim_attempts (user_id, ip_address, code_hint, outcome) VALUES (?, ?, ?, ?)',
            [$userId, $ip, $hint, $outcome]
        );
    }

    /** @return array{error:string} */
    private function refuse(int $userId, string $ip, ?string $hint, string $outcome, string $message): array
    {
        $this->logAttempt($userId, $ip, $hint, $outcome);
        return ['error' => $message];
    }
}

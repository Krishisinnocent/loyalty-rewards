<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use App\Support\DomainException;

/** The reward catalogue and customers' redemptions. */
final class RewardService
{
    private Database $db;
    private PointsLedger $ledger;

    public function __construct(Database $db)
    {
        $this->db = $db;
        $this->ledger = new PointsLedger($db);
    }

    /**
     * Creates a reward, or updates it when $id is given.
     *
     * @param int|null $stockSeen Stock shown on the owner's form. If customers
     *                            redeemed since then, the save is refused so an
     *                            old figure cannot overwrite the new one.
     */
    public function save(?int $id, string $name, string $description, int $cost, int $stock, bool $active, ?int $stockSeen = null): int
    {
        $name = trim($name);
        $description = trim($description);
        if ($name === '' || mb_strlen($name) > 100) {
            throw new DomainException('Enter a reward name of up to 100 characters.');
        }
        if (mb_strlen($description) > 255) {
            throw new DomainException('Keep the description under 255 characters.');
        }
        if ($cost < 1 || $cost > 1000000) {
            throw new DomainException('Points cost must be between 1 and 1000000.');
        }
        if ($stock < 0 || $stock > 1000000) {
            throw new DomainException('Stock must be between 0 and 1000000.');
        }
        $values = [$name, $description, $cost, $stock, $active ? 1 : 0];
        if ($id === null) {
            return $this->db->insert(
                'INSERT INTO rewards (name, description, points_cost, stock, is_active) VALUES (?, ?, ?, ?, ?)',
                $values
            );
        }
        $this->db->transaction(function (Database $db) use ($id, $values, $stockSeen): void {
            $current = $db->one('SELECT stock FROM rewards WHERE id = ? FOR UPDATE', [$id]);
            if ($current === null) {
                throw new DomainException('Reward not found.');
            }
            if ($stockSeen !== null && (int) $current['stock'] !== $stockSeen) {
                throw new DomainException(
                    "Stock changed to {$current['stock']} while you were editing. Nothing was saved. Check the figure and save again."
                );
            }
            $db->run(
                'UPDATE rewards SET name = ?, description = ?, points_cost = ?, stock = ?, is_active = ? WHERE id = ?',
                array_merge($values, [$id])
            );
        });
        return $id;
    }

    /**
     * Spends points on a reward.
     *
     * @param string $token Unique per form, so a double click or resend
     *                      cannot create a second redemption.
     * @return string Voucher code to show at collection.
     */
    public function redeem(int $userId, int $rewardId, string $token): string
    {
        if (preg_match('/^[a-f0-9]{32}$/D', $token) !== 1) {
            throw new DomainException('Reload the rewards page and try again.');
        }
        return $this->db->transaction(function (Database $db) use ($userId, $rewardId, $token): string {
            $user = $db->one("SELECT status FROM users WHERE id = ? AND role = 'customer' FOR UPDATE", [$userId]);
            if ($user === null || $user['status'] !== 'active') {
                throw new DomainException('This account cannot redeem rewards.');
            }
            $repeat = $db->one('SELECT voucher_code, user_id FROM redemptions WHERE request_token = ?', [$token]);
            if ($repeat !== null) {
                if ((int) $repeat['user_id'] !== $userId) {
                    throw new DomainException('Reload the rewards page and try again.');
                }
                return $repeat['voucher_code'];
            }
            $reward = $db->one('SELECT * FROM rewards WHERE id = ? FOR UPDATE', [$rewardId]);
            if ($reward === null || !$reward['is_active']) {
                throw new DomainException('This reward is no longer available.');
            }
            if ((int) $reward['stock'] < 1) {
                throw new DomainException('This reward is out of stock.');
            }
            $cost = (int) $reward['points_cost'];
            $balance = $this->ledger->balance($userId);
            if ($balance < $cost) {
                throw new DomainException('You need ' . ($cost - $balance) . ' more points for this reward.');
            }
            $db->run('UPDATE rewards SET stock = stock - 1 WHERE id = ?', [$rewardId]);
            $voucher = 'RW-' . CodeGenerator::random(8);
            $redemptionId = $db->insert(
                'INSERT INTO redemptions (user_id, reward_id, points_spent, voucher_code, request_token)
                 VALUES (?, ?, ?, ?, ?)',
                [$userId, $rewardId, $cost, $voucher, $token]
            );
            $this->ledger->add($userId, -$cost, 'redemption', 'Redeemed ' . $reward['name'], null, $redemptionId);
            return $voucher;
        });
    }

    /** The owner hands over the reward, or cancels and refunds it. */
    public function resolve(int $redemptionId, int $ownerId, bool $fulfil, string $note): void
    {
        $note = trim($note);
        if (!$fulfil && $note === '') {
            throw new DomainException('Give a reason when cancelling.');
        }
        $this->db->transaction(function (Database $db) use ($redemptionId, $ownerId, $fulfil, $note): void {
            $owned = $db->one('SELECT user_id FROM redemptions WHERE id = ?', [$redemptionId]);
            if ($owned === null) {
                throw new DomainException('Redemption not found.');
            }
            $db->one('SELECT id FROM users WHERE id = ? FOR UPDATE', [$owned['user_id']]);
            $redemption = $db->one(
                'SELECT r.*, w.name AS reward_name FROM redemptions r
                 JOIN rewards w ON w.id = r.reward_id WHERE r.id = ? FOR UPDATE',
                [$redemptionId]
            );
            if ($redemption['status'] !== 'requested') {
                throw new DomainException('This redemption is already closed.');
            }
            $db->run(
                'UPDATE redemptions SET status = ?, resolved_at = NOW(), resolved_by = ?, note = ? WHERE id = ?',
                [$fulfil ? 'fulfilled' : 'cancelled', $ownerId, mb_substr($note, 0, 255), $redemptionId]
            );
            if (!$fulfil) {
                $db->run('UPDATE rewards SET stock = stock + 1 WHERE id = ?', [$redemption['reward_id']]);
                $this->ledger->add(
                    (int) $redemption['user_id'],
                    (int) $redemption['points_spent'],
                    'refund',
                    'Refund: ' . $redemption['reward_name'] . ' cancelled',
                    null,
                    $redemptionId,
                    $ownerId
                );
            }
        });
    }
}

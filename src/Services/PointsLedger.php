<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use App\Support\DomainException;

/**
 * Points are never stored as a single editable number. Every movement is a
 * ledger row and the balance is their sum, so each point can be traced.
 */
final class PointsLedger
{
    /** Tier name => points earned from boxes needed to reach it. */
    public const TIERS = ['Bronze' => 0, 'Silver' => 500, 'Gold' => 1500];

    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function balance(int $userId): int
    {
        return (int) $this->db->value(
            'SELECT COALESCE(SUM(delta), 0) FROM points_ledger WHERE user_id = ?',
            [$userId]
        );
    }

    /** @return array{name:string,earned:int,next:?string,needed:int,floor:int,ceiling:int} */
    public function tier(int $userId): array
    {
        $earned = (int) $this->db->value(
            "SELECT COALESCE(SUM(delta), 0) FROM points_ledger WHERE user_id = ? AND entry_type = 'claim'",
            [$userId]
        );
        $name = 'Bronze';
        $floor = 0;
        $next = null;
        $ceiling = $earned;
        foreach (self::TIERS as $tier => $threshold) {
            if ($earned >= $threshold) {
                $name = $tier;
                $floor = $threshold;
            } else {
                $next = $tier;
                $ceiling = $threshold;
                break;
            }
        }
        return [
            'name' => $name,
            'earned' => $earned,
            'next' => $next,
            'needed' => max(0, $ceiling - $earned),
            'floor' => $floor,
            'ceiling' => $ceiling,
        ];
    }

    public function add(
        int $userId,
        int $delta,
        string $type,
        string $note,
        ?int $claimId = null,
        ?int $redemptionId = null,
        ?int $createdBy = null
    ): void {
        $this->db->run(
            'INSERT INTO points_ledger (user_id, delta, entry_type, claim_id, redemption_id, note, created_by)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [$userId, $delta, $type, $claimId, $redemptionId, mb_substr($note, 0, 255), $createdBy]
        );
    }

    /** Manual correction by the owner. A reason is required and balance stays >= 0. */
    public function adjust(int $userId, int $delta, string $reason, int $ownerId): void
    {
        $reason = trim($reason);
        if ($delta === 0 || abs($delta) > 100000) {
            throw new DomainException('Enter a points change between -100000 and 100000, not zero.');
        }
        if ($reason === '') {
            throw new DomainException('Give a reason for the adjustment.');
        }
        $this->db->transaction(function (Database $db) use ($userId, $delta, $reason, $ownerId): void {
            // Lock the customer so two balance changes cannot interleave.
            $user = $db->one("SELECT id FROM users WHERE id = ? AND role = 'customer' FOR UPDATE", [$userId]);
            if ($user === null) {
                throw new DomainException('Customer not found.');
            }
            if ($this->balance($userId) + $delta < 0) {
                throw new DomainException('This would make the balance negative.');
            }
            $this->add($userId, $delta, 'adjustment', $reason, null, null, $ownerId);
        });
    }
}

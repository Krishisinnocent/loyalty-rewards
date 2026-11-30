<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Database;

/** Read-only figures for the owner's screens. */
final class ReportService
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /** @return array<string,int> */
    public function summary(): array
    {
        $count = fn (string $sql): int => (int) $this->db->value($sql);
        return [
            'activated' => $count("SELECT COUNT(*) FROM codes k JOIN batches b ON b.id = k.batch_id WHERE b.status = 'active'"),
            'claimed' => $count("SELECT COUNT(*) FROM codes k JOIN batches b ON b.id = k.batch_id WHERE b.status = 'active' AND k.status = 'claimed'"),
            'customers' => $count("SELECT COUNT(*) FROM users WHERE role = 'customer'"),
            'issued' => $count("SELECT COALESCE(SUM(delta), 0) FROM points_ledger WHERE entry_type IN ('claim','adjustment')"),
            'spent' => -$count("SELECT COALESCE(SUM(delta), 0) FROM points_ledger WHERE entry_type IN ('redemption','refund')"),
            'outstanding' => $count('SELECT COALESCE(SUM(delta), 0) FROM points_ledger'),
            'pending_claims' => $count("SELECT COUNT(*) FROM claims WHERE status = 'pending'"),
            'open_redemptions' => $count("SELECT COUNT(*) FROM redemptions WHERE status = 'requested'"),
            'refused_24h' => $count("SELECT COUNT(*) FROM claim_attempts WHERE outcome NOT IN ('approved','pending') AND created_at > NOW() - INTERVAL 1 DAY"),
        ];
    }

    /** @return array<string,int> Date => boxes claimed, with empty days included. */
    public function claimsPerDay(int $days = 14): array
    {
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $series[date('Y-m-d', strtotime("-$i days"))] = 0;
        }
        $rows = $this->db->all(
            "SELECT DATE(created_at) AS day, COUNT(*) AS total FROM claims
             WHERE status <> 'rejected' AND created_at >= ? GROUP BY DATE(created_at)",
            [array_key_first($series) . ' 00:00:00']
        );
        foreach ($rows as $row) {
            if (isset($series[$row['day']])) {
                $series[$row['day']] = (int) $row['total'];
            }
        }
        return $series;
    }

    /** @return array<int,array<string,mixed>> */
    public function productPerformance(): array
    {
        return $this->db->all(
            "SELECT p.name, p.sku,
                    COUNT(k.id) AS activated,
                    COALESCE(SUM(k.status = 'claimed'), 0) AS claimed
             FROM products p
             LEFT JOIN batches b ON b.product_id = p.id AND b.status = 'active'
             LEFT JOIN codes k ON k.batch_id = b.id
             GROUP BY p.id, p.name, p.sku
             ORDER BY claimed DESC, p.name"
        );
    }

    /** @return array<int,array<string,mixed>> Networks with refused codes this week. */
    public function riskyNetworks(): array
    {
        return $this->db->all(
            "SELECT ip_address, COUNT(*) AS refused, COUNT(DISTINCT user_id) AS accounts, MAX(created_at) AS last_seen
             FROM claim_attempts
             WHERE outcome NOT IN ('approved','pending','own_repeat') AND created_at > NOW() - INTERVAL 7 DAY
             GROUP BY ip_address ORDER BY refused DESC LIMIT 20"
        );
    }

    /** @return array<int,array<string,mixed>> Networks used by several customers. */
    public function sharedNetworks(): array
    {
        return $this->db->all(
            'SELECT c.ip_address, COUNT(DISTINCT c.user_id) AS accounts, COUNT(*) AS claims,
                    GROUP_CONCAT(DISTINCT u.name ORDER BY u.name SEPARATOR \', \') AS names
             FROM claims c JOIN users u ON u.id = c.user_id
             WHERE c.created_at > NOW() - INTERVAL 30 DAY
             GROUP BY c.ip_address HAVING accounts > 1 ORDER BY accounts DESC LIMIT 20'
        );
    }
}

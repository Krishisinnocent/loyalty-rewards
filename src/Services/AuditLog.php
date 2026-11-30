<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Database;

final class AuditLog
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    public function record(int $actorId, string $action, string $details, string $ip): void
    {
        $this->db->run(
            'INSERT INTO audit_log (actor_id, action, details, ip_address) VALUES (?, ?, ?, ?)',
            [$actorId, $action, mb_substr($details, 0, 255), $ip]
        );
    }
}

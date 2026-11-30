<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\ReportService;
use App\Support\View;

/** Dashboard and monitoring screens for the factory owner. */
final class OwnerController extends Controller
{
    public function dashboard(): void
    {
        $reports = new ReportService($this->db);
        View::render('owner/dashboard', [
            'title' => 'Overview',
            'summary' => $reports->summary(),
            'series' => $reports->claimsPerDay(),
            'products' => $reports->productPerformance(),
            'pending' => $this->db->all(
                "SELECT c.id, c.points, c.flag_reason, c.created_at, u.name
                 FROM claims c JOIN users u ON u.id = c.user_id
                 WHERE c.status = 'pending' ORDER BY c.id LIMIT 5"
            ),
        ], 'owner');
    }

    public function security(): void
    {
        $reports = new ReportService($this->db);
        View::render('owner/security', [
            'title' => 'Fraud monitor',
            'risky' => $reports->riskyNetworks(),
            'shared' => $reports->sharedNetworks(),
            'attempts' => $this->db->all(
                "SELECT a.*, u.name FROM claim_attempts a JOIN users u ON u.id = a.user_id
                 WHERE a.outcome NOT IN ('approved') ORDER BY a.id DESC LIMIT 50"
            ),
        ], 'owner');
    }

    public function activityLog(): void
    {
        $pager = $this->paginate((int) $this->db->value('SELECT COUNT(*) FROM audit_log'), 30);
        View::render('owner/audit', [
            'title' => 'Activity log',
            'entries' => $this->db->all(
                "SELECT a.*, u.name FROM audit_log a JOIN users u ON u.id = a.actor_id
                 ORDER BY a.id DESC LIMIT {$pager['per']} OFFSET {$pager['offset']}"
            ),
            'pager' => $pager,
        ], 'owner');
    }
}

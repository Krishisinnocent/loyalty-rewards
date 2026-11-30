<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\PointsLedger;
use App\Support\DomainException;
use App\Support\Request;
use App\Support\View;

/** The owner's view of customer accounts. */
final class MemberController extends Controller
{
    public function index(): void
    {
        $search = trim(mb_substr(Request::query('q'), 0, 80));
        $where = "WHERE u.role = 'customer'";
        $params = [];
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $where .= ' AND (u.name LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)';
            $params = [$like, $like, $like];
        }
        $pager = $this->paginate((int) $this->db->value("SELECT COUNT(*) FROM users u $where", $params));
        View::render('owner/customers', [
            'title' => 'Customers',
            'search' => $search,
            'customers' => $this->db->all(
                "SELECT u.id, u.name, u.email, u.phone, u.status, u.created_at,
                        (SELECT COALESCE(SUM(delta), 0) FROM points_ledger l WHERE l.user_id = u.id) AS balance,
                        (SELECT COUNT(*) FROM claims c WHERE c.user_id = u.id) AS boxes
                 FROM users u $where ORDER BY u.name LIMIT {$pager['per']} OFFSET {$pager['offset']}",
                $params
            ),
            'pager' => $pager,
        ], 'owner');
    }

    public function show(): void
    {
        $customer = $this->find(Request::queryInt('id'));
        $ledger = new PointsLedger($this->db);
        View::render('owner/customer', [
            'title' => $customer['name'],
            'customer' => $customer,
            'balance' => $ledger->balance((int) $customer['id']),
            'tier' => $ledger->tier((int) $customer['id']),
            'entries' => $this->db->all(
                'SELECT * FROM points_ledger WHERE user_id = ? ORDER BY created_at DESC, id DESC LIMIT 50',
                [$customer['id']]
            ),
            'attempts' => $this->db->all(
                'SELECT * FROM claim_attempts WHERE user_id = ? ORDER BY id DESC LIMIT 20',
                [$customer['id']]
            ),
        ], 'owner');
    }

    public function setStatus(): void
    {
        $customer = $this->find(Request::postInt('id') ?? 0);
        $this->act(function () use ($customer): string {
            $status = Request::post('status');
            if (!in_array($status, ['active', 'blocked'], true)) {
                throw new DomainException('Unknown status.');
            }
            $this->db->run("UPDATE users SET status = ? WHERE id = ? AND role = 'customer'", [$status, $customer['id']]);
            $this->audit('customer.' . ($status === 'blocked' ? 'block' : 'unblock'), $customer['email']);
            return $status === 'blocked' ? 'Customer blocked.' : 'Customer unblocked.';
        }, '/owner/customer', ['id' => $customer['id']]);
    }

    public function adjust(): void
    {
        $customer = $this->find(Request::postInt('id') ?? 0);
        $this->act(function () use ($customer): string {
            $delta = Request::postInt('delta') ?? 0;
            $reason = Request::post('reason');
            (new PointsLedger($this->db))->adjust((int) $customer['id'], $delta, $reason, $this->userId());
            $this->audit('points.adjust', $customer['email'] . " $delta: " . trim($reason));
            return 'Points adjusted.';
        }, '/owner/customer', ['id' => $customer['id']]);
    }

    /** @return array<string,mixed> */
    private function find(int $id): array
    {
        return $this->db->one(
            "SELECT id, name, email, phone, status, created_at, signup_ip FROM users WHERE id = ? AND role = 'customer'",
            [$id]
        ) ?? $this->notFound();
    }
}

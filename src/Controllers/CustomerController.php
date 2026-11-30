<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\ClaimService;
use App\Services\PointsLedger;
use App\Services\RewardService;
use App\Support\DomainException;
use App\Support\Request;
use App\Support\Session;
use App\Support\View;

/** Pages for a signed-in customer. Every query is limited to their own ID. */
final class CustomerController extends Controller
{
    public function dashboard(): void
    {
        $ledger = new PointsLedger($this->db);
        $balance = $ledger->balance($this->userId());
        View::render('customer/dashboard', [
            'title' => 'My points',
            'balance' => $balance,
            'tier' => $ledger->tier($this->userId()),
            'waiting' => (int) $this->db->value(
                "SELECT COALESCE(SUM(points), 0) FROM claims WHERE user_id = ? AND status = 'pending'",
                [$this->userId()]
            ),
            'claims' => $this->claimRows(6),
            'nextReward' => $this->db->one(
                'SELECT name, points_cost FROM rewards
                 WHERE is_active = 1 AND stock > 0 AND points_cost > ? ORDER BY points_cost LIMIT 1',
                [$balance]
            ),
            'result' => Session::pull('claim_result'),
            'code' => Session::pull('claim_code') ?? '',
        ]);
    }

    public function claim(): void
    {
        $code = mb_substr(Request::post('code'), 0, 40);
        try {
            $result = (new ClaimService($this->db))->claim($this->userId(), $code, Request::ip());
            Session::put('claim_result', $result);
        } catch (DomainException $error) {
            Session::put('claim_result', ['status' => 'error', 'message' => $error->getMessage()]);
            Session::put('claim_code', $code);
        }
        $this->redirect('/claim');
    }

    public function rewards(): void
    {
        View::render('customer/rewards', [
            'title' => 'Rewards',
            'balance' => (new PointsLedger($this->db))->balance($this->userId()),
            'rewards' => $this->db->all('SELECT * FROM rewards WHERE is_active = 1 ORDER BY points_cost'),
            'redemptions' => $this->db->all(
                'SELECT r.*, w.name FROM redemptions r JOIN rewards w ON w.id = r.reward_id
                 WHERE r.user_id = ? ORDER BY r.id DESC LIMIT 20',
                [$this->userId()]
            ),
        ]);
    }

    public function redeem(): void
    {
        $this->act(function (): string {
            $voucher = (new RewardService($this->db))->redeem(
                $this->userId(),
                Request::postInt('reward_id') ?? 0,
                Request::post('request_token')
            );
            return "Reward reserved. Show voucher $voucher at the factory outlet to collect it.";
        }, '/rewards');
    }

    public function history(): void
    {
        $pager = $this->paginate((int) $this->db->value(
            'SELECT COUNT(*) FROM points_ledger WHERE user_id = ?',
            [$this->userId()]
        ), 20);
        View::render('customer/history', [
            'title' => 'History',
            'entries' => $this->db->all(
                "SELECT * FROM points_ledger WHERE user_id = ?
                 ORDER BY created_at DESC, id DESC LIMIT {$pager['per']} OFFSET {$pager['offset']}",
                [$this->userId()]
            ),
            'claims' => $this->claimRows(50),
            'pager' => $pager,
        ]);
    }

    /** @return array<int,array<string,mixed>> */
    private function claimRows(int $limit): array
    {
        return $this->db->all(
            "SELECT c.*, k.code_hint, p.name AS product_name
             FROM claims c
             JOIN codes k ON k.id = c.code_id
             JOIN batches b ON b.id = k.batch_id
             JOIN products p ON p.id = b.product_id
             WHERE c.user_id = ? ORDER BY c.created_at DESC, c.id DESC LIMIT $limit",
            [$this->userId()]
        );
    }
}

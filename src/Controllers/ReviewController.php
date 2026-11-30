<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\ClaimService;
use App\Services\RewardService;
use App\Support\Csv;
use App\Support\Request;
use App\Support\View;

/** Held claims and reward hand-overs: the owner's work queues. */
final class ReviewController extends Controller
{
    private const CLAIM_SQL =
        'SELECT c.*, u.name, u.email, u.phone, k.code_hint, p.name AS product_name,
                b.id AS batch_id, b.batch_no, b.status AS batch_status
         FROM claims c
         JOIN users u ON u.id = c.user_id
         JOIN codes k ON k.id = c.code_id
         JOIN batches b ON b.id = k.batch_id
         JOIN products p ON p.id = b.product_id';

    public function claims(): void
    {
        $status = $this->status(['pending', 'approved', 'rejected', 'all'], 'pending');
        [$where, $params] = $status === 'all' ? ['', []] : [' WHERE c.status = ?', [$status]];
        $pager = $this->paginate((int) $this->db->value("SELECT COUNT(*) FROM claims c$where", $params));
        // Oldest first while reviewing; newest first when browsing.
        $order = $status === 'pending' ? 'ASC' : 'DESC';
        View::render('owner/claims', [
            'title' => 'Claims',
            'status' => $status,
            'claims' => $this->db->all(
                self::CLAIM_SQL . "$where ORDER BY c.id $order LIMIT {$pager['per']} OFFSET {$pager['offset']}",
                $params
            ),
            'pager' => $pager,
        ], 'owner');
    }

    public function review(): void
    {
        $this->act(function (): string {
            $id = Request::postInt('claim_id') ?? 0;
            $approve = Request::post('decision') === 'approve';
            if (!$approve && Request::post('decision') !== 'reject') {
                throw new \App\Support\DomainException('Choose approve or reject.');
            }
            $note = Request::post('note');
            (new ClaimService($this->db))->review($id, $this->userId(), $approve, $note);
            $this->audit($approve ? 'claim.approve' : 'claim.reject', "Claim #$id " . trim($note));
            return $approve ? 'Claim approved. Points added.' : 'Claim rejected. The code is blocked.';
        }, '/owner/claims');
    }

    public function exportClaims(): void
    {
        $this->audit('claims.export', 'CSV of all claims');
        $rows = $this->db->all(self::CLAIM_SQL . ' ORDER BY c.id');
        Csv::download(
            'claims-' . date('Y-m-d') . '.csv',
            ['claim_id', 'date', 'customer', 'email', 'product', 'batch', 'code_ending', 'points', 'status', 'flag', 'ip'],
            array_map(fn (array $r): array => [
                $r['id'], $r['created_at'], $r['name'], $r['email'], $r['product_name'], $r['batch_no'],
                $r['code_hint'], $r['points'], $r['status'], $r['flag_reason'], $r['ip_address'],
            ], $rows)
        );
    }

    public function redemptions(): void
    {
        $status = $this->status(['requested', 'fulfilled', 'cancelled', 'all'], 'requested');
        $voucher = strtoupper(trim(Request::query('voucher')));
        if ($voucher !== '') {
            [$where, $params, $status] = [' WHERE r.voucher_code = ?', [$voucher], 'all'];
        } else {
            [$where, $params] = $status === 'all' ? ['', []] : [' WHERE r.status = ?', [$status]];
        }
        $pager = $this->paginate((int) $this->db->value("SELECT COUNT(*) FROM redemptions r$where", $params));
        View::render('owner/redemptions', [
            'title' => 'Redemptions',
            'status' => $status,
            'voucher' => $voucher,
            'redemptions' => $this->db->all(
                "SELECT r.*, w.name AS reward_name, u.name, u.phone FROM redemptions r
                 JOIN rewards w ON w.id = r.reward_id JOIN users u ON u.id = r.user_id
                 $where ORDER BY r.id DESC LIMIT {$pager['per']} OFFSET {$pager['offset']}",
                $params
            ),
            'pager' => $pager,
        ], 'owner');
    }

    public function resolve(): void
    {
        $this->act(function (): string {
            $id = Request::postInt('redemption_id') ?? 0;
            $fulfil = Request::post('decision') === 'fulfil';
            if (!$fulfil && Request::post('decision') !== 'cancel') {
                throw new \App\Support\DomainException('Choose hand over or cancel.');
            }
            $note = Request::post('note');
            (new RewardService($this->db))->resolve($id, $this->userId(), $fulfil, $note);
            $this->audit($fulfil ? 'redemption.fulfil' : 'redemption.cancel', "Redemption #$id " . trim($note));
            return $fulfil ? 'Marked as handed over.' : 'Redemption cancelled. Points and stock returned.';
        }, '/owner/redemptions');
    }

    private function status(array $allowed, string $default): string
    {
        $status = Request::query('status');
        return in_array($status, $allowed, true) ? $status : $default;
    }
}

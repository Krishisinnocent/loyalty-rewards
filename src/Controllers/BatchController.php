<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\BatchService;
use App\Support\Config;
use App\Support\Csv;
use App\Support\DomainException;
use App\Support\Request;
use App\Support\Session;
use App\Support\View;

/**
 * Batches and printed codes.
 *
 * Plain codes exist only in the owner's session straight after creation, so the
 * labels can be printed once. They are gone after "Done", sign-out or timeout.
 */
final class BatchController extends Controller
{
    private const LIST_SQL =
        "SELECT b.*, p.name AS product_name,
                (SELECT COUNT(*) FROM codes k WHERE k.batch_id = b.id AND k.status = 'claimed') AS claimed
         FROM batches b JOIN products p ON p.id = b.product_id";

    public function index(): void
    {
        View::render('owner/batches', [
            'title' => 'Batches and codes',
            'batches' => $this->db->all(self::LIST_SQL . ' ORDER BY b.id DESC LIMIT 100'),
            'products' => $this->db->all('SELECT id, name, points_per_box FROM products WHERE is_active = 1 ORDER BY name'),
            'lookup' => Session::pull('lookup'),
        ], 'owner');
    }

    public function create(): void
    {
        try {
            $batch = (new BatchService($this->db))->create(
                Request::postInt('product_id') ?? 0,
                Request::postInt('quantity') ?? 0,
                Request::post('expires_on'),
                $this->userId()
            );
        } catch (DomainException $error) {
            Session::flash('error', $error->getMessage());
            $this->redirect('/owner/batches');
        }
        $exports = Session::get('exports') ?? [];
        $exports[$batch['id']] = $batch['codes'];
        Session::put('exports', $exports);
        $this->audit('batch.create', $batch['batch_no'] . ', ' . count($batch['codes']) . ' codes');
        Session::flash('success', 'Batch created. Print or download the codes now, then activate the batch when the boxes ship.');
        $this->redirect('/owner/batches/view', ['id' => $batch['id']]);
    }

    public function show(): void
    {
        $batch = $this->find(Request::queryInt('id'));
        $counts = ['unused' => 0, 'claimed' => 0, 'void' => 0];
        foreach ($this->db->all('SELECT status, COUNT(*) AS total FROM codes WHERE batch_id = ? GROUP BY status', [$batch['id']]) as $row) {
            $counts[$row['status']] = (int) $row['total'];
        }
        View::render('owner/batch', [
            'title' => 'Batch ' . $batch['batch_no'],
            'batch' => $batch,
            'counts' => $counts,
            'canExport' => isset((Session::get('exports') ?? [])[$batch['id']]),
            'claims' => $this->db->all(
                'SELECT c.*, k.code_hint, u.name FROM claims c
                 JOIN codes k ON k.id = c.code_id JOIN users u ON u.id = c.user_id
                 WHERE k.batch_id = ? ORDER BY c.id DESC LIMIT 50',
                [$batch['id']]
            ),
        ], 'owner');
    }

    public function activate(): void
    {
        $batch = $this->find(Request::postInt('id') ?? 0);
        $this->act(function () use ($batch): string {
            (new BatchService($this->db))->activate((int) $batch['id']);
            $this->audit('batch.activate', $batch['batch_no']);
            return 'Batch activated. Its codes can now be claimed.';
        }, '/owner/batches/view', ['id' => $batch['id']]);
    }

    public function void(): void
    {
        $batch = $this->find(Request::postInt('id') ?? 0);
        $this->act(function () use ($batch): string {
            $reason = Request::post('reason');
            $count = (new BatchService($this->db))->void((int) $batch['id'], $reason);
            $this->audit('batch.void', $batch['batch_no'] . ': ' . trim($reason));
            return "Batch voided. $count unused codes can no longer be claimed.";
        }, '/owner/batches/view', ['id' => $batch['id']]);
    }

    public function lookup(): void
    {
        $found = (new BatchService($this->db))->lookup(mb_substr(Request::post('code'), 0, 40));
        Session::put('lookup', $found ?? false);
        $this->redirect('/owner/batches');
    }

    public function voidCode(): void
    {
        $this->act(function (): string {
            $id = Request::postInt('code_id') ?? 0;
            (new BatchService($this->db))->voidCode($id);
            $this->audit('code.void', "Code record #$id");
            return 'Code voided. It can no longer be claimed.';
        }, '/owner/batches');
    }

    public function csv(): void
    {
        $batch = $this->find(Request::queryInt('id'));
        $codes = $this->exportable($batch);
        $this->audit('batch.export', $batch['batch_no'] . ' CSV');
        $rows = array_map(fn (string $code): array => [
            $batch['batch_no'], $batch['product_name'], $code, $this->claimLink($code), $batch['expires_on'],
        ], $codes);
        Csv::download('codes-' . $batch['batch_no'] . '.csv', ['batch', 'product', 'code', 'claim_link', 'expires_on'], $rows);
    }

    public function labels(): void
    {
        $batch = $this->find(Request::queryInt('id'));
        $labels = array_map(
            fn (string $code): array => ['code' => $code, 'link' => $this->claimLink($code)],
            $this->exportable($batch)
        );
        $this->audit('batch.export', $batch['batch_no'] . ' labels');
        View::render('owner/labels', ['title' => 'Labels ' . $batch['batch_no'], 'batch' => $batch, 'labels' => $labels], 'print');
    }

    public function discard(): void
    {
        $batch = $this->find(Request::postInt('id') ?? 0);
        $exports = Session::get('exports') ?? [];
        unset($exports[$batch['id']]);
        Session::put('exports', $exports);
        Session::flash('success', 'The plain codes have been removed from this session.');
        $this->redirect('/owner/batches/view', ['id' => $batch['id']]);
    }

    /** The code sits after "#", so it is never sent to or logged by the server. */
    private function claimLink(string $code): string
    {
        return rtrim(Config::get('APP_URL', 'http://localhost:8080'), '/') . '/claim#code=' . $code;
    }

    /** @return array<string,mixed> */
    private function find(int $id): array
    {
        return $this->db->one(self::LIST_SQL . ' WHERE b.id = ?', [$id]) ?? $this->notFound();
    }

    /** @return string[] */
    private function exportable(array $batch): array
    {
        $codes = (Session::get('exports') ?? [])[$batch['id']] ?? null;
        if ($codes === null) {
            Session::flash('error', 'Plain codes are only available right after a batch is created. If they were lost, void this batch and create a new one.');
            $this->redirect('/owner/batches/view', ['id' => $batch['id']]);
        }
        return $codes;
    }
}

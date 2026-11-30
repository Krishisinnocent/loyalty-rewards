<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use App\Support\DomainException;

/** Production batches and their codes: create, activate, void. */
final class BatchService
{
    public const MAX_QUANTITY = 1000;

    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /**
     * Creates a draft batch with its codes.
     *
     * @return array{id:int,batch_no:string,codes:string[]} The only time the
     *         plain codes exist; the database keeps their hashes.
     */
    public function create(int $productId, int $quantity, string $expiresOn, int $ownerId): array
    {
        if ($quantity < 1 || $quantity > self::MAX_QUANTITY) {
            throw new DomainException('Quantity must be between 1 and ' . self::MAX_QUANTITY . '.');
        }
        $date = \DateTimeImmutable::createFromFormat('!Y-m-d', $expiresOn);
        if ($date === false || $date->format('Y-m-d') !== $expiresOn || $expiresOn <= date('Y-m-d')) {
            throw new DomainException('Choose an expiry date after today.');
        }

        return $this->db->transaction(function (Database $db) use ($productId, $quantity, $expiresOn, $ownerId): array {
            $product = $db->one('SELECT sku, is_active FROM products WHERE id = ?', [$productId]);
            if ($product === null || !$product['is_active']) {
                throw new DomainException('Choose an active product.');
            }
            $batchNo = $product['sku'] . '-' . date('ymd') . '-' . CodeGenerator::random(4);
            $batchId = $db->insert(
                'INSERT INTO batches (product_id, batch_no, quantity, expires_on, created_by) VALUES (?, ?, ?, ?, ?)',
                [$productId, $batchNo, $quantity, $expiresOn, $ownerId]
            );

            $insert = $db->pdo()->prepare(
                'INSERT INTO codes (batch_id, code_hash, code_hint) VALUES (?, ?, ?)'
            );
            $codes = [];
            for ($i = 0; $i < $quantity; $i++) {
                $code = CodeGenerator::random();
                // A repeat is practically impossible; the UNIQUE key would abort the batch.
                $insert->execute([$batchId, CodeGenerator::hash($code), substr($code, -4)]);
                $codes[] = CodeGenerator::format($code);
            }
            return ['id' => $batchId, 'batch_no' => $batchNo, 'codes' => $codes];
        });
    }

    /** Codes become redeemable, normally when the boxes leave the factory. */
    public function activate(int $batchId): void
    {
        $changed = $this->db->run(
            "UPDATE batches SET status = 'active', activated_at = NOW()
             WHERE id = ? AND status = 'draft' AND expires_on >= CURDATE()",
            [$batchId]
        )->rowCount();
        if ($changed !== 1) {
            throw new DomainException('Only a draft batch that has not expired can be activated.');
        }
    }

    /** For stolen or recalled stock. Points already approved are not removed. */
    public function void(int $batchId, string $reason): int
    {
        $reason = trim($reason);
        if ($reason === '') {
            throw new DomainException('Give a reason for voiding the batch.');
        }
        return $this->db->transaction(function (Database $db) use ($batchId, $reason): int {
            $changed = $db->run(
                "UPDATE batches SET status = 'voided', voided_at = NOW(), void_reason = ?
                 WHERE id = ? AND status <> 'voided'",
                [mb_substr($reason, 0, 255), $batchId]
            )->rowCount();
            if ($changed !== 1) {
                throw new DomainException('This batch is already voided or does not exist.');
            }
            return $db->run(
                "UPDATE codes SET status = 'void' WHERE batch_id = ? AND status = 'unused'",
                [$batchId]
            )->rowCount();
        });
    }

    /** @return array<string,mixed>|null Details of one box code, for support queries. */
    public function lookup(string $input): ?array
    {
        $code = CodeGenerator::normalize($input);
        if ($code === null) {
            return null;
        }
        return $this->db->one(
            'SELECT c.id, c.status, c.code_hint, c.claimed_at, c.claimed_by,
                    b.id AS batch_id, b.batch_no, b.status AS batch_status, b.expires_on,
                    p.name AS product_name, u.name AS claimed_by_name
             FROM codes c
             JOIN batches b ON b.id = c.batch_id
             JOIN products p ON p.id = b.product_id
             LEFT JOIN users u ON u.id = c.claimed_by
             WHERE c.code_hash = ?',
            [CodeGenerator::hash($code)]
        );
    }

    /** Blocks a single unused code, for example a damaged or photographed label. */
    public function voidCode(int $codeId): void
    {
        $changed = $this->db->run(
            "UPDATE codes SET status = 'void' WHERE id = ? AND status = 'unused'",
            [$codeId]
        )->rowCount();
        if ($changed !== 1) {
            throw new DomainException('Only an unused code can be voided.');
        }
    }
}

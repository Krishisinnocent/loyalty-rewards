<?php
declare(strict_types=1);

namespace App\Services;

use App\Support\Database;
use App\Support\DomainException;

final class ProductService
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
    }

    /** Creates a product, or updates it when $id is given. */
    public function save(?int $id, string $name, string $sku, int $points, bool $active): int
    {
        $name = trim($name);
        $sku = strtoupper(trim($sku));
        if ($name === '' || mb_strlen($name) > 100) {
            throw new DomainException('Enter a product name of up to 100 characters.');
        }
        if (preg_match('/^[A-Z0-9\-]{2,20}$/D', $sku) !== 1) {
            throw new DomainException('SKU must be 2 to 20 letters, numbers or hyphens.');
        }
        if ($points < 1 || $points > 10000) {
            throw new DomainException('Points per box must be between 1 and 10000.');
        }
        try {
            if ($id === null) {
                return $this->db->insert(
                    'INSERT INTO products (name, sku, points_per_box, is_active) VALUES (?, ?, ?, ?)',
                    [$name, $sku, $points, $active ? 1 : 0]
                );
            }
            $this->db->run(
                'UPDATE products SET name = ?, sku = ?, points_per_box = ?, is_active = ? WHERE id = ?',
                [$name, $sku, $points, $active ? 1 : 0, $id]
            );
            return $id;
        } catch (\PDOException $error) {
            if ((int) ($error->errorInfo[1] ?? 0) === 1062) {
                throw new DomainException('Another product already uses this SKU.');
            }
            throw $error;
        }
    }
}

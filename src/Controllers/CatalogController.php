<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Services\ProductService;
use App\Services\RewardService;
use App\Support\DomainException;
use App\Support\Request;
use App\Support\View;

/** The owner's products and rewards. */
final class CatalogController extends Controller
{
    public function products(): void
    {
        View::render('owner/products', [
            'title' => 'Products',
            'products' => $this->db->all('SELECT * FROM products ORDER BY name'),
        ], 'owner');
    }

    public function saveProduct(): void
    {
        $this->act(function (): string {
            $id = Request::postInt('id');
            $name = Request::post('name');
            $points = Request::postInt('points_per_box') ?? 0;
            (new ProductService($this->db))->save(
                $id,
                $name,
                Request::post('sku'),
                $points,
                Request::post('is_active') === '1'
            );
            $this->audit($id === null ? 'product.create' : 'product.update', trim($name) . ", $points points per box");
            return 'Product saved.';
        }, '/owner/products');
    }

    public function rewards(): void
    {
        View::render('owner/rewards', [
            'title' => 'Rewards',
            'rewards' => $this->db->all('SELECT * FROM rewards ORDER BY points_cost'),
        ], 'owner');
    }

    public function saveReward(): void
    {
        $this->act(function (): string {
            $id = Request::postInt('id');
            $name = Request::post('name');
            $cost = Request::postInt('points_cost');
            $stock = Request::postInt('stock');
            if ($cost === null || $stock === null) {
                throw new DomainException('Points cost and stock must be whole numbers.');
            }
            (new RewardService($this->db))->save(
                $id,
                $name,
                Request::post('description'),
                $cost,
                $stock,
                Request::post('is_active') === '1',
                // Required when editing; -1 never matches, so a missing value is refused.
                $id === null ? null : (Request::postInt('stock_seen') ?? -1)
            );
            $this->audit($id === null ? 'reward.create' : 'reward.update', trim($name) . ", $cost points, stock $stock");
            return 'Reward saved.';
        }, '/owner/rewards');
    }
}

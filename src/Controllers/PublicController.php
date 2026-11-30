<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Support\View;

final class PublicController extends Controller
{
    public function home(): void
    {
        View::render('home', [
            'title' => 'Rewards for every box',
            'rewards' => $this->db->all(
                'SELECT name, description, points_cost FROM rewards WHERE is_active = 1 ORDER BY points_cost LIMIT 4'
            ),
        ]);
    }
}

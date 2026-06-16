<?php
namespace App\Controllers;

use App\Core\Database;
use App\Core\View;

class DashboardController
{
    public function index(): string
    {
        $stats = [
            'customers' => (int)Database::fetch('SELECT COUNT(*) AS c FROM customers')['c'],
            'transactions' => (int)Database::fetch('SELECT COUNT(*) AS c FROM point_transactions')['c'],
            'batches' => (int)Database::fetch('SELECT COUNT(*) AS c FROM import_batches')['c'],
            'total_points' => (float)Database::fetch('SELECT COALESCE(SUM(points),0) AS s FROM point_transactions')['s'],
        ];

        $byBrand = Database::fetchAll(
            'SELECT b.name, b.code,
                    COALESCE(SUM(pt.points),0) AS total
             FROM brands b
             LEFT JOIN point_transactions pt ON pt.brand_id = b.id
             GROUP BY b.id, b.name, b.code, b.display_order
             ORDER BY b.display_order'
        );

        $topCustomers = Database::fetchAll(
            'SELECT c.id, c.name, COALESCE(SUM(pt.points),0) AS total
             FROM customers c
             LEFT JOIN point_transactions pt ON pt.customer_id = c.id
             GROUP BY c.id, c.name
             ORDER BY total DESC
             LIMIT 10'
        );

        $recentBatches = Database::fetchAll(
            'SELECT ib.*, u.full_name AS imported_by_name
             FROM import_batches ib
             LEFT JOIN users u ON u.id = ib.imported_by
             ORDER BY ib.created_at DESC LIMIT 5'
        );

        return View::render('dashboard.index', compact('stats', 'byBrand', 'topCustomers', 'recentBatches'));
    }
}

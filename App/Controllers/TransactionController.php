<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\Transaction;

class TransactionController
{
    public function store(): void
    {
        if (!Auth::can('transactions.create')) { http_response_code(403); echo View::render('errors/403'); return; }

        $cid    = (int)($_POST['customer_id'] ?? 0);
        $bid    = (int)($_POST['brand_id'] ?? 0);
        $points = (float)str_replace(',', '', $_POST['points'] ?? '0');
        $type   = $_POST['transaction_type'] ?? 'manual_add';
        $year   = (int)($_POST['period_year']  ?? date('Y'));
        $month  = (int)($_POST['period_month'] ?? date('n'));
        $desc   = trim($_POST['description'] ?? '') ?: null;

        if (!$cid || !$bid || $points == 0) {
            flash('error', 'Customer, brand, and non-zero points are required.');
            back();
        }

        if ($type === 'manual_deduct' && $points > 0) $points = -$points;

        $periodDate = sprintf('%04d-%02d-01', $year, max(1, min(12, $month)));

        Transaction::create([
            'customer_id'      => $cid,
            'brand_id'         => $bid,
            'points'           => $points,
            'transaction_type' => $type,
            'period_year'      => $year,
            'period_month'     => $month,
            'period_date'      => $periodDate,
            'description'      => $desc,
            'created_by'       => Auth::user()['id'] ?? null,
        ]);

        flash('success', 'Transaction added.');
        redirect('/ledger/customers/' . $cid);
    }

    public function destroy(int $id): void
    {
        if (!Auth::can('transactions.delete')) { http_response_code(403); echo View::render('errors/403'); return; }
        $tx = Transaction::find($id);
        if (!$tx) { back(); }
        Transaction::delete($id);
        flash('success', 'Transaction removed.');
        redirect('/ledger/customers/' . $tx['customer_id']);
    }
}

<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\Customer;

class CustomerApprovalController
{
    public function index(): string
    {
        if (!Auth::can('customers.edit')) { http_response_code(403); return View::render('errors/403'); }
        return View::render('customer_approvals.index', [
            'pending' => Customer::pendingApprovals(),
        ]);
    }

    public function approve(int $id): void
    {
        if (!Auth::can('customers.edit')) { http_response_code(403); echo View::render('errors/403'); return; }

        $customer = Customer::find($id);
        if (!$customer) { http_response_code(404); echo View::render('errors/404'); return; }

        Customer::approve($id, (int)(auth()['id'] ?? 0));
        flash('success', "Customer {$customer['name']} approved. They can now log in.");
        redirect('/approvals');
    }

    public function reject(int $id): void
    {
        if (!Auth::can('customers.edit')) { http_response_code(403); echo View::render('errors/403'); return; }

        $customer = Customer::find($id);
        if (!$customer) { http_response_code(404); echo View::render('errors/404'); return; }

        Customer::reject($id, (int)(auth()['id'] ?? 0));
        flash('success', "Customer {$customer['name']} rejected and suspended.");
        redirect('/approvals');
    }
}

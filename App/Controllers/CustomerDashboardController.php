<?php
namespace App\Controllers;

use App\Core\View;
use App\Models\Customer;
use App\Models\HeatEvent;

class CustomerDashboardController
{
    /** GET /my */
    public function index(): string
    {
        $cid = (int)($_SESSION['customer_id'] ?? 0);
        if (!$cid) redirect('/login');

        $profile = Customer::profile($cid);
        if (empty($profile)) {
            unset($_SESSION['customer_id']);
            redirect('/login');
        }

        // Active events the customer can browse
        $events = array_filter(HeatEvent::all(true), function($ev) {
            $status = HeatEvent::computeStatus($ev);
            return $status !== 'past' && $status !== 'inactive';
        });

        return View::render('customer_dashboard.index', array_merge($profile, [
            'events' => array_values($events),
        ]));
    }

    /** GET /my/profile */
    public function profile(): string
    {
        $cid = (int)($_SESSION['customer_id'] ?? 0);
        if (!$cid) redirect('/login');

        $customer = Customer::find($cid);
        if (!$customer) {
            unset($_SESSION['customer_id']);
            redirect('/login');
        }

        return View::render('customer_dashboard.profile', ['customer' => $customer]);
    }

    /** POST /my/profile */
    public function updateProfile(): void
    {
        $cid = (int)($_SESSION['customer_id'] ?? 0);
        if (!$cid) redirect('/login');

        $phone           = trim($_POST['phone'] ?? '') ?: null;
        $billing_address = trim($_POST['billing_address'] ?? '') ?: null;
        $medical_license = trim($_POST['medical_license'] ?? '') ?: null;

        \App\Core\Database::execute(
            'UPDATE customers SET phone = :p, billing_address = :ba, medical_license = :ml WHERE id = :id',
            [':p' => $phone, ':ba' => $billing_address, ':ml' => $medical_license, ':id' => $cid]
        );

        flash('success', 'Profile updated.');
        redirect('/my/profile');
    }
}

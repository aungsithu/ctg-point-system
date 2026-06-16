<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Models\ActivityLog;
use App\Models\Brand;
use App\Models\Customer;

class CustomerController
{
    public function index(): string
    {
        if (!Auth::can('customers.view')) { http_response_code(403); return View::render('errors/403'); }

        $page  = (int)($_GET['page']  ?? 1);
        $q     = trim($_GET['q']     ?? '');
        $year  = (int)($_GET['year'] ?? 0);
        $month = (int)($_GET['month'] ?? 0);

        $filters = [];
        if ($q)     $filters['q']     = $q;
        if ($year)  $filters['year']  = $year;
        if ($month) $filters['month'] = $month;

        $result = Customer::paginate($filters, $page, 25);

        return View::render('customers.index', [
            'result'  => $result,
            'filters' => $filters,
            'q'       => $q,
            'year'    => $year,
            'month'   => $month,
        ]);
    }

    public function create(): string
    {
        if (!Auth::can('customers.create')) { http_response_code(403); return View::render('errors/403'); }
        return View::render('customers.create');
    }

    public function store(): void
    {
        if (!Auth::can('customers.create')) { http_response_code(403); echo View::render('errors/403'); return; }

        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            flash('error', 'Name is required.');
            redirect('/ledger/customers/create');
        }

        if (Customer::findByName($name)) {
            flash('error', 'A customer with this name already exists.');
            redirect('/ledger/customers/create');
        }

        $id = Customer::create([
            'name'  => $name,
            'phone' => trim($_POST['phone'] ?? '') ?: null,
            'email' => trim($_POST['email'] ?? '') ?: null,
            'notes' => trim($_POST['notes'] ?? '') ?: null,
        ]);

        flash('success', 'Customer created.');
        ActivityLog::write('customer.created', "Customer #{$id} '{$name}' created.", (int)(auth()['id'] ?? 0));
        redirect('/ledger/customers/' . $id);
    }

    public function show(int $id): string
    {
        if (!Auth::can('customers.view')) {
            http_response_code(403);
            return View::render('errors/403');
        }

        $profile = Customer::profile($id);
        if (empty($profile)) {
            http_response_code(404);
            return View::render('errors/404');
        }

        return View::render('customers.show', $profile);
    }

    public function edit(int $id): string
    {
        if (!Auth::can('customers.edit')) { http_response_code(403); return View::render('errors/403'); }

        $customer = Customer::find($id);
        if (!$customer) { http_response_code(404); return View::render('errors/404'); }

        return View::render('customers.edit', ['customer' => $customer]);
    }

    public function update(int $id): void
    {
        if (!Auth::can('customers.edit')) { http_response_code(403); echo View::render('errors/403'); return; }

        $customer = Customer::find($id);
        if (!$customer) { http_response_code(404); echo View::render('errors/404'); return; }

        $name = trim($_POST['name'] ?? '');
        if ($name === '') {
            flash('error', 'Name is required.');
            redirect("/ledger/customers/$id/edit");
        }

        Customer::update($id, [
            'name'  => $name,
            'phone' => trim($_POST['phone'] ?? '') ?: null,
            'email' => trim($_POST['email'] ?? '') ?: null,
            'notes' => trim($_POST['notes'] ?? '') ?: null,
        ]);

        flash('success', 'Customer updated.');
        ActivityLog::write('customer.updated', "Customer #{$id} '{$name}' updated.", (int)(auth()['id'] ?? 0));
        redirect("/ledger/customers/$id");
    }

    public function destroy(int $id): void
    {
        if (!Auth::can('customers.delete')) { http_response_code(403); echo View::render('errors/403'); return; }
        Customer::delete($id);
        ActivityLog::write('customer.deleted', "Customer #{$id} deleted.", (int)(auth()['id'] ?? 0));
        flash('success', 'Customer deleted.');
        redirect('/ledger/customers');
    }
}

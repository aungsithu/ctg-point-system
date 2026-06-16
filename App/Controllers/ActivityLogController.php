<?php
namespace App\Controllers;

use App\Core\View;
use App\Models\ActivityLog;

class ActivityLogController
{
    public function index(): string
    {
        if ((auth()['role'] ?? '') !== 'superadmin') {
            http_response_code(403);
            return View::render('errors/403');
        }

        $page = max(1, (int)($_GET['page'] ?? 1));
        $filters = [];
        if (!empty($_GET['action'])) $filters['action']  = $_GET['action'];
        if (!empty($_GET['q']))      $filters['q']       = trim($_GET['q']);

        $result  = ActivityLog::paginate($filters, $page, 50);
        $actions = ActivityLog::actions();

        return View::render('activity_logs.index', [
            'result'  => $result,
            'filters' => $filters,
            'actions' => $actions,
        ]);
    }
}

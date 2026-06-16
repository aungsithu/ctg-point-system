<?php
namespace App\Middleware;

use App\Core\Auth;

class ManagerMiddleware
{
    public function handle(): bool
    {
        if (!Auth::check()) { redirect('/portal'); return false; }
        if (!in_array(Auth::role(), ['superadmin', 'admin', 'staff'], true)) {
            http_response_code(403);
            echo \App\Core\View::render('errors/403');
            return false;
        }
        return true;
    }
}

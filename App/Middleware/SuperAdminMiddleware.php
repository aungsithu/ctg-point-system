<?php
namespace App\Middleware;

use App\Core\Auth;

class SuperAdminMiddleware
{
    public function handle(): bool
    {
        if (!Auth::check()) { redirect('/portal'); return false; }
        if (Auth::role() !== 'superadmin') {
            http_response_code(403);
            echo \App\Core\View::render('errors/403');
            return false;
        }
        return true;
    }
}

<?php
namespace App\Middleware;

use App\Core\Auth;

class AuthMiddleware
{
    public function handle(): bool
    {
        if (!Auth::check()) {
            redirect('/portal');
            return false;
        }
        return true;
    }
}

<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Models\ActivityLog;

class AuthController
{
    public function showLogin(): string
    {
        return View::render('auth.login');
    }

    public function login(): void
    {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            Session::flash('flash', ['type' => 'error', 'message' => 'Please enter username and password.']);
            redirect('/portal');
        }

        if (!Auth::attempt($username, $password)) {
            ActivityLog::write('login.failed', "Failed login attempt for username: {$username}");
            Session::flash('flash', ['type' => 'error', 'message' => 'Invalid credentials.']);
            redirect('/portal');
        }

        $user = auth();
        ActivityLog::write('login', "Admin login: {$user['username']} ({$user['role']})", (int)$user['id']);
        redirect('/console');
    }

    public function logout(): void
    {
        $user = auth();
        if ($user) {
            ActivityLog::write('logout', "Admin logout: {$user['username']}", (int)$user['id']);
        }
        Auth::logout();
        redirect('/portal');
    }
}

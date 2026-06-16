<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\View;
use App\Models\User;

class UserController
{
    public function index(): string
    {
        return View::render('users.index', ['users' => User::all()]);
    }

    public function create(): string
    {
        return View::render('users.create');
    }

    public function store(): void
    {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $name     = trim($_POST['full_name'] ?? '');
        $role     = $_POST['role'] ?? 'user';
        $password = $_POST['password'] ?? '';

        if ($username === '' || $email === '' || $name === '' || $password === '') {
            flash('error', 'All fields are required.');
            redirect('/vault/create');
        }
        if (strlen($password) < 8) {
            flash('error', 'Password must be at least 8 characters.');
            redirect('/vault/create');
        }
        if (!in_array($role, ['superadmin','admin','staff','user'], true)) {
            flash('error', 'Invalid role.');
            redirect('/vault/create');
        }
        if (User::existsUsername($username)) {
            flash('error', 'Username already taken.');
            redirect('/vault/create');
        }

        User::create([
            'username'  => $username,
            'email'     => $email,
            'full_name' => $name,
            'role'      => $role,
            'password'  => $password,
            'is_active' => 1,
        ]);

        flash('success', 'User created.');
        redirect('/vault');
    }

    public function edit(int $id): string
    {
        $user = User::find($id);
        if (!$user) { http_response_code(404); return View::render('errors/404'); }
        return View::render('users.edit', ['user' => $user]);
    }

    public function update(int $id): void
    {
        $user = User::find($id);
        if (!$user) { http_response_code(404); echo View::render('errors/404'); return; }

        $data = [
            'username'  => trim($_POST['username']  ?? $user['username']),
            'email'     => trim($_POST['email']     ?? $user['email']),
            'full_name' => trim($_POST['full_name'] ?? $user['full_name']),
            'role'      => $_POST['role'] ?? $user['role'],
            'is_active' => isset($_POST['is_active']) ? 1 : 0,
        ];

        if (!in_array($data['role'], ['superadmin','admin','staff','user'], true)) {
            flash('error', 'Invalid role.');
            redirect("/vault/$id/edit");
        }

        if (User::existsUsername($data['username'], $id)) {
            flash('error', 'Username already taken.');
            redirect("/vault/$id/edit");
        }

        if (!empty($_POST['password'])) {
            if (strlen($_POST['password']) < 8) {
                flash('error', 'Password must be at least 8 characters.');
                redirect("/vault/$id/edit");
            }
            $data['password'] = $_POST['password'];
        }

        User::update($id, $data);
        flash('success', 'User updated.');
        redirect('/vault');
    }

    public function destroy(int $id): void
    {
        $current = Auth::user()['id'] ?? null;
        if ($current === $id) {
            flash('error', 'You cannot delete your own account.');
            redirect('/vault');
        }
        User::delete($id);
        flash('success', 'User deleted.');
        redirect('/vault');
    }
}

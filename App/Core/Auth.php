<?php
namespace App\Core;

use App\Models\User;

class Auth
{
    public static function attempt(string $username, string $password): bool
    {
        $user = User::findByUsernameOrEmail($username);
        if (!$user || !$user['is_active']) return false;
        if (!password_verify($password, $user['password_hash'])) return false;

        Session::regenerate();
        Session::set('_auth_user', [
            'id'        => (int)$user['id'],
            'username'  => $user['username'],
            'email'     => $user['email'],
            'full_name' => $user['full_name'],
            'role'      => $user['role'],
        ]);

        User::touchLastLogin((int)$user['id']);
        return true;
    }

    public static function logout(): void
    {
        Session::destroy();
    }

    public static function check(): bool
    {
        return Session::get('_auth_user') !== null;
    }

    public static function user(): ?array
    {
        return Session::get('_auth_user');
    }

    public static function role(): ?string
    {
        $u = self::user();
        return $u['role'] ?? null;
    }

    /**
     * Permission map. superadmin always wins.
     */
    public static function can(string $action): bool
    {
        $role = self::role();
        if (!$role) return false;
        if ($role === 'superadmin') return true;

        $permissions = [
            'admin' => [
                'customers.view', 'customers.create', 'customers.edit', 'customers.delete',
                'imports.view', 'imports.create', 'imports.delete',
                'exports.run',
                'transactions.view', 'transactions.create', 'transactions.delete',
                'users.view', 'users.create', 'users.edit',
                'events.view', 'events.create', 'events.edit', 'events.delete',
                'redemptions.view', 'redemptions.create', 'redemptions.manage',
                'dashboard.view',
            ],
            'staff' => [
                'customers.view', 'customers.create', 'customers.edit',
                'imports.view', 'imports.create',
                'exports.run',
                'transactions.view', 'transactions.create',
                'events.view',
                'redemptions.view', 'redemptions.create',
                'dashboard.view',
            ],
            'user' => [
                'customers.view',
                'transactions.view',
                'dashboard.view',
            ],
        ];

        return in_array($action, $permissions[$role] ?? [], true);
    }
}

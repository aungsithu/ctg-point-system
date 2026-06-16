<?php
namespace App\Controllers;

use App\Core\Auth;
use App\Core\Session;
use App\Core\View;
use App\Models\User;

class ProfileController
{
    public function show(): string
    {
        $u = User::find((int)Auth::user()['id']);
        return View::render('profile.show', ['user' => $u]);
    }

    /**
     * POST /profile — update name + email only (no password here).
     */
    public function update(): void
    {
        $id   = (int)Auth::user()['id'];
        $user = User::find($id);
        if (!$user) { redirect('/console'); }

        $data = [
            'email'     => trim($_POST['email']     ?? $user['email']),
            'full_name' => trim($_POST['full_name'] ?? $user['full_name']),
        ];

        User::update($id, $data);
        $this->refreshSession($id);

        flash('success', t('profile.msg_updated'));
        redirect('/profile');
    }

    /**
     * POST /profile/password — change password only.
     * Separate route so the form action matches what the router expects.
     */
    public function updatePassword(): void
    {
        $id   = (int)Auth::user()['id'];
        $user = User::find($id);
        if (!$user) { redirect('/console'); }

        $current = $_POST['current_password']    ?? '';
        $new     = $_POST['new_password']        ?? '';
        $confirm = $_POST['new_password_confirm'] ?? '';

        if (!password_verify($current, $user['password_hash'])) {
            flash('error', t('profile.msg_wrong_current'));
            redirect('/profile');
        }

        if (strlen($new) < 8) {
            flash('error', 'New password must be at least 8 characters.');
            redirect('/profile');
        }

        if ($new !== $confirm) {
            flash('error', t('auth.passwords_dont_match'));
            redirect('/profile');
        }

        User::update($id, ['password' => $new]);
        $this->refreshSession($id);

        flash('success', t('profile.msg_pw_updated'));
        redirect('/profile');
    }

    // ── Helpers ─────────────────────────────────────────────────────────

    private function refreshSession(int $id): void
    {
        $fresh = User::find($id);
        if (!$fresh) return;
        Session::set('_auth_user', [
            'id'        => (int)$fresh['id'],
            'username'  => $fresh['username'],
            'email'     => $fresh['email'],
            'full_name' => $fresh['full_name'],
            'role'      => $fresh['role'],
        ]);
    }
}

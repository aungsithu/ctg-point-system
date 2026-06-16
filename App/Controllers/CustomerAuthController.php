<?php
namespace App\Controllers;

use App\Core\Database;
use App\Core\Session;
use App\Core\View;
use App\Models\Customer;

class CustomerAuthController
{
    /** GET /signup */
    public function showSignup(): string
    {
        if (!empty($_SESSION['customer_id'])) {
            redirect('/my');
        }
        return View::render('customer_auth.signup', ['old' => $_SESSION['old'] ?? []]);
    }

    /** POST /signup */
    public function signup(): void
    {
        $name             = trim($_POST['name'] ?? '');
        $email            = trim($_POST['email'] ?? '');
        $phone            = trim($_POST['phone'] ?? '') ?: null;
        $billing_address  = trim($_POST['billing_address'] ?? '') ?: null;
        $medical_license  = trim($_POST['medical_license'] ?? '') ?: null;
        $license_type     = in_array($_POST['license_type'] ?? '', ['medical','clinic','other'], true) ? $_POST['license_type'] : null;
        $password         = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        $errors = [];
        if ($name === '') $errors[] = 'Name is required.';
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
        if (strlen($password) < 8) $errors[] = 'Password must be at least 8 characters.';
        if ($password !== $password_confirm) $errors[] = 'Passwords do not match.';

        // Check email isn't already used
        if ($email !== '') {
            $existing = Database::fetch('SELECT id FROM customers WHERE email = :e LIMIT 1', [':e' => $email]);
            if ($existing) {
                $errors[] = 'An account with this email already exists.';
            }
        }

        if (!empty($errors)) {
            $_SESSION['old'] = $_POST;
            unset($_SESSION['old']['password'], $_SESSION['old']['password_confirm']);
            flash('error', implode(' ', $errors));
            redirect('/signup');
        }

        // Check if there's an existing imported customer with this email — link to it
        $existingImported = Database::fetch(
            'SELECT id FROM customers WHERE email = :e AND password_hash IS NULL LIMIT 1',
            [':e' => $email]
        );

        if ($existingImported) {
            // Link the new registration to the existing customer record
            Database::execute(
                'UPDATE customers
                 SET password_hash = :ph, billing_address = :ba, medical_license = :ml,
                     license_type = :lt, phone = COALESCE(phone, :ph2),
                     account_status = "pending_approval", registered_at = NOW()
                 WHERE id = :id',
                [
                    ':ph'  => password_hash($password, PASSWORD_BCRYPT),
                    ':ba'  => $billing_address,
                    ':ml'  => $medical_license,
                    ':lt'  => $license_type,
                    ':ph2' => $phone,
                    ':id'  => $existingImported['id'],
                ]
            );
            flash('success', 'Account linked to existing customer record. Awaiting admin approval.');
        } else {
            // Brand new customer
            $name_normalized = mb_strtolower(trim($name), 'UTF-8');
            $name_normalized = preg_replace('/\s+/u', ' ', $name_normalized);

            Database::insert(
                'INSERT INTO customers
                    (name, name_normalized, email, phone, password_hash,
                     billing_address, medical_license, license_type,
                     account_status, registered_at)
                 VALUES
                    (:n, :nn, :e, :p, :ph, :ba, :ml, :lt, "pending_approval", NOW())',
                [
                    ':n'  => $name,
                    ':nn' => $name_normalized,
                    ':e'  => $email,
                    ':p'  => $phone,
                    ':ph' => password_hash($password, PASSWORD_BCRYPT),
                    ':ba' => $billing_address,
                    ':ml' => $medical_license,
                    ':lt' => $license_type,
                ]
            );
            flash('success', 'Account created. Awaiting admin approval before you can log in.');
        }

        unset($_SESSION['old']);
        redirect('/login');
    }

    /** GET /login */
    public function showLogin(): string
    {
        if (!empty($_SESSION['customer_id'])) {
            redirect('/my');
        }
        return View::render('customer_auth.login');
    }

    /** POST /login */
    public function login(): void
    {
        $email    = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($email === '' || $password === '') {
            flash('error', 'Email and password are required.');
            redirect('/login');
        }

        $customer = Database::fetch(
            'SELECT * FROM customers WHERE email = :e AND password_hash IS NOT NULL LIMIT 1',
            [':e' => $email]
        );

        if (!$customer) {
            flash('error', 'No account found with that email. Did you sign up first?');
            redirect('/login');
        }

        if (!password_verify($password, $customer['password_hash'])) {
            flash('error', 'Invalid password.');
            redirect('/login');
        }

        if ($customer['account_status'] === 'pending_approval') {
            flash('error', 'Your account is still pending admin approval. Please wait for an administrator to activate it.');
            redirect('/login');
        }

        if ($customer['account_status'] === 'suspended') {
            flash('error', 'Your account has been suspended. Please contact support.');
            redirect('/login');
        }

        if ($customer['account_status'] === 'imported') {
            flash('error', 'Your account is not registered for self-service yet. Please contact support to activate online access.');
            redirect('/login');
        }

        // Login successful — only 'active' status reaches here
        // Clear any existing staff session to avoid conflicts
        unset($_SESSION['_auth_user']);

        $_SESSION['customer_id']    = (int)$customer['id'];
        $_SESSION['customer_name']  = $customer['name'];
        $_SESSION['customer_email'] = $customer['email'];

        Database::execute(
            'UPDATE customers SET last_login_at = NOW() WHERE id = :id',
            [':id' => $customer['id']]
        );

        // Force session write before redirect to avoid race conditions
        session_write_close();

        redirect('/my');
    }

    /** GET /logout (customer) */
    public function logout(): void
    {
        unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['customer_email']);
        flash('success', 'You have been signed out.');
        redirect('/login');
    }
}
<?php

namespace App\Controllers;

use App\Config;
use App\Middleware\Auth;
use App\Models\User;
use App\Services\AuditLogger;

class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            header('Location: /dashboard');
            exit;
        }
        $error = $_SESSION['login_error'] ?? null;
        unset($_SESSION['login_error']);
        require __DIR__ . '/../views/auth/login.php';
    }

    public function login(): void
    {
        $config = Config::get();
        $sec    = $config['security'];

        $email    = trim(strtolower($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        $fail = function (string $message) {
            $_SESSION['login_error'] = $message;
            header('Location: /login');
            exit;
        };

        if ($email === '' || $password === '') {
            $fail('Please enter both email and password.');
        }

        $user = User::findByEmail($email);

        // Constant-shape response whether or not the user exists, to avoid
        // user-enumeration timing differences.
        $dummyHash = '$2y$10$N9qo8uLOickgx2ZMRZoMye.IjZAgcfl7p92ldGxad68LJZdL17lhWy';
        $hashToCheck = $user['password_hash'] ?? $dummyHash;
        $passwordOk  = password_verify($password, $hashToCheck);

        if (!$user || !$user['is_active']) {
            $fail('Invalid email or password.');
        }

        if (User::isLocked($user)) {
            $fail('This account is temporarily locked due to repeated failed attempts. Please try again later.');
        }

        if (!$passwordOk) {
            User::registerFailedLogin((int) $user['id'], $sec['max_login_attempts'], $sec['lockout_minutes']);
            AuditLogger::log('auth.login_failed', 'user', (int) $user['id']);
            $fail('Invalid email or password.');
        }

        User::clearFailedLogins((int) $user['id']);
        Auth::login($user);
        AuditLogger::log('auth.login_success', 'user', (int) $user['id']);

        $redirect = $_SESSION['intended_url'] ?? '/dashboard';
        unset($_SESSION['intended_url']);
        header('Location: ' . $redirect);
        exit;
    }

    public function logout(): void
    {
        $user = Auth::user();
        if ($user) {
            AuditLogger::log('auth.logout', 'user', (int) $user['id']);
        }
        Auth::logout();
        header('Location: /login');
        exit;
    }
}

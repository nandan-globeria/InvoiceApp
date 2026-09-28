<?php

namespace App\Middleware;

class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']);
    }

    /** Aborts (redirects to /login) unless the user is authenticated. */
    public static function require(): void
    {
        if (!self::check()) {
            $_SESSION['intended_url'] = $_SERVER['REQUEST_URI'] ?? '/';
            header('Location: /login');
            exit;
        }
    }

    public static function login(array $userRow): void
    {
        Session::regenerate();
        // Never keep the password hash in the session payload.
        unset($userRow['password_hash']);
        $_SESSION['user'] = $userRow;
    }

    public static function logout(): void
    {
        Session::destroy();
    }
}

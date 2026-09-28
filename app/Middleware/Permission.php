<?php

namespace App\Middleware;

/**
 * Simple role -> module permission matrix.
 *
 *   super_admin : everything, including user management
 *   admin       : everything except user management
 *   accountant  : customers, items (read/write), invoices, payments —
 *                 no settings, no GST-rate config, no user management
 */
class Permission
{
    private const MATRIX = [
        'customers' => ['super_admin', 'admin', 'accountant'],
        'items'     => ['super_admin', 'admin', 'accountant'],
        'gst'       => ['super_admin', 'admin'],
        'invoices'  => ['super_admin', 'admin', 'accountant'],
        'payments'  => ['super_admin', 'admin', 'accountant'],
        'reports'   => ['super_admin', 'admin', 'accountant'],
        'settings'  => ['super_admin', 'admin'],
        'users'     => ['super_admin'],
    ];

    public static function can(string $module): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }
        return in_array($user['role'], self::MATRIX[$module] ?? [], true);
    }

    /** Aborts with 403 unless the current user's role may access $module. */
    public static function require(string $module): void
    {
        if (!self::can($module)) {
            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            exit;
        }
    }
}

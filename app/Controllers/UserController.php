<?php

namespace App\Controllers;

use App\Middleware\Auth;
use App\Models\User;
use App\Services\AuditLogger;

class UserController
{
    public function index(): void
    {
        $users = User::all();
        $error = $_SESSION['user_mgmt_error'] ?? null;
        $success = $_SESSION['user_mgmt_success'] ?? null;
        unset($_SESSION['user_mgmt_error'], $_SESSION['user_mgmt_success']);

        $pageTitle = 'Admin Users';
        require __DIR__ . '/../views/layouts/app.php';
        require __DIR__ . '/../views/users/index.php';
        require __DIR__ . '/../views/layouts/app_footer.php';
    }

    public function store(): void
    {
        $name  = trim($_POST['name'] ?? '');
        $email = trim(strtolower($_POST['email'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');
        $role  = $_POST['role'] ?? 'accountant';

        $errors = [];
        if ($name === '') $errors[] = 'Name is required.';
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'A valid email is required.';
        if (strlen($password) < 10) $errors[] = 'Password must be at least 10 characters.';
        if (!in_array($role, ['super_admin', 'admin', 'accountant'], true)) $errors[] = 'Invalid role.';
        if ($email && User::findByEmail($email)) $errors[] = 'A user with that email already exists.';

        if ($errors) {
            $_SESSION['user_mgmt_error'] = implode(' ', $errors);
            header('Location: /users');
            exit;
        }

        $id = User::create($name, $email, $password, $role);
        AuditLogger::log('user.create', 'user', $id, null, ['name' => $name, 'email' => $email, 'role' => $role]);

        $_SESSION['user_mgmt_success'] = 'Admin user created.';
        header('Location: /users');
        exit;
    }

    public function update(int $id): void
    {
        $currentUser = Auth::user();
        $role = $_POST['role'] ?? 'accountant';
        $isActive = !empty($_POST['is_active']);
        $newPassword = (string) ($_POST['new_password'] ?? '');

        if ((int) $currentUser['id'] === $id && !$isActive) {
            $_SESSION['user_mgmt_error'] = 'You cannot disable your own account.';
            header('Location: /users');
            exit;
        }
        if ((int) $currentUser['id'] === $id && $role !== 'super_admin') {
            $_SESSION['user_mgmt_error'] = 'You cannot demote your own account.';
            header('Location: /users');
            exit;
        }
        if (!in_array($role, ['super_admin', 'admin', 'accountant'], true)) {
            $_SESSION['user_mgmt_error'] = 'Invalid role.';
            header('Location: /users');
            exit;
        }

        $existing = User::findById($id);
        if (!$existing) {
            http_response_code(404);
            echo 'User not found.';
            return;
        }

        User::updateRoleAndStatus($id, $role, $isActive);
        AuditLogger::log('user.update', 'user', $id, ['role' => $existing['role'], 'is_active' => $existing['is_active']], ['role' => $role, 'is_active' => $isActive]);

        if ($newPassword !== '') {
            if (strlen($newPassword) < 10) {
                $_SESSION['user_mgmt_error'] = 'New password must be at least 10 characters (role/status changes were saved).';
                header('Location: /users');
                exit;
            }
            User::resetPassword($id, $newPassword);
            AuditLogger::log('user.password_reset', 'user', $id, null, null);
        }

        $_SESSION['user_mgmt_success'] = 'User updated.';
        header('Location: /users');
        exit;
    }
}

<?php

namespace App\Models;

use App\Database;
use PDO;

class User
{
    public static function findByEmail(string $email): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE email = :email LIMIT 1');
        $stmt->execute(['email' => $email]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findById(int $id): ?array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function isLocked(array $user): bool
    {
        return !empty($user['locked_until']) && strtotime($user['locked_until']) > time();
    }

    public static function registerFailedLogin(int $userId, int $maxAttempts, int $lockoutMinutes): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT failed_login_count FROM users WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $userId]);
            $count = (int) $stmt->fetchColumn() + 1;

            if ($count >= $maxAttempts) {
                $upd = $pdo->prepare(
                    'UPDATE users SET failed_login_count = :c, locked_until = DATE_ADD(NOW(), INTERVAL :m MINUTE) WHERE id = :id'
                );
                $upd->execute(['c' => $count, 'm' => $lockoutMinutes, 'id' => $userId]);
            } else {
                $upd = $pdo->prepare('UPDATE users SET failed_login_count = :c WHERE id = :id');
                $upd->execute(['c' => $count, 'id' => $userId]);
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function clearFailedLogins(int $userId): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE users SET failed_login_count = 0, locked_until = NULL, last_login_at = NOW() WHERE id = :id'
        );
        $stmt->execute(['id' => $userId]);
    }

    public static function create(string $name, string $email, string $password, string $role): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO users (name, email, password_hash, role, is_active)
             VALUES (:name, :email, :hash, :role, 1)'
        );
        $stmt->execute([
            'name'  => $name,
            'email' => $email,
            'hash'  => password_hash($password, PASSWORD_BCRYPT),
            'role'  => $role,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function all(): array
    {
        $stmt = Database::connection()->query('SELECT id, name, email, role, is_active, last_login_at, created_at FROM users ORDER BY name');
        return $stmt->fetchAll();
    }

    public static function updateRoleAndStatus(int $id, string $role, bool $isActive): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET role = :role, is_active = :active WHERE id = :id');
        $stmt->execute(['role' => $role, 'active' => $isActive ? 1 : 0, 'id' => $id]);
    }

    public static function resetPassword(int $id, string $newPassword): void
    {
        $stmt = Database::connection()->prepare('UPDATE users SET password_hash = :hash, failed_login_count = 0, locked_until = NULL WHERE id = :id');
        $stmt->execute(['hash' => password_hash($newPassword, PASSWORD_BCRYPT), 'id' => $id]);
    }
}

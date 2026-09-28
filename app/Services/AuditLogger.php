<?php

namespace App\Services;

use App\Database;
use App\Middleware\Auth;
use PDO;

class AuditLogger
{
    /**
     * @param string     $action     e.g. 'invoice.issue', 'item.update', 'user.disable'
     * @param string     $entityType e.g. 'invoice', 'item', 'customer'
     * @param int|null   $entityId
     * @param array|null $oldValues  associative array of changed-from values (nullable fields omitted)
     * @param array|null $newValues  associative array of changed-to values
     */
    public static function log(
        string $action,
        string $entityType,
        ?int $entityId,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        $pdo = Database::connection();
        $user = Auth::user();

        $stmt = $pdo->prepare(
            'INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_values, new_values, ip_address, created_at)
             VALUES (:user_id, :action, :entity_type, :entity_id, :old_values, :new_values, :ip, NOW())'
        );

        $stmt->execute([
            'user_id'     => $user['id'] ?? null,
            'action'      => $action,
            'entity_type' => $entityType,
            'entity_id'   => $entityId,
            'old_values'  => $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_UNICODE) : null,
            'new_values'  => $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_UNICODE) : null,
            'ip'          => $_SERVER['REMOTE_ADDR'] ?? null,
        ]);
    }
}

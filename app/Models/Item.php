<?php

namespace App\Models;

use App\Database;
use PDO;

class Item
{
    public static function paginated(string $q = '', string $status = 'active', int $page = 1, int $perPage = 25): array
    {
        $pdo = Database::connection();
        $where = [];
        $params = [];

        if ($status === 'active') {
            $where[] = 'i.is_active = 1';
        } elseif ($status === 'inactive') {
            $where[] = 'i.is_active = 0';
        }
        if ($q !== '') {
            $where[] = '(i.item_code LIKE :q1 OR i.name LIKE :q2 OR i.hsn_sac LIKE :q3)';
            $params['q1'] = "%{$q}%";
            $params['q2'] = "%{$q}%";
            $params['q3'] = "%{$q}%";
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM items i {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $pdo->prepare(
            "SELECT i.*, g.rate AS gst_rate, g.label AS gst_label
             FROM items i JOIN gst_rates g ON g.id = i.gst_rate_id
             {$whereSql}
             ORDER BY i.name ASC
             LIMIT :limit OFFSET :offset"
        );
        foreach ($params as $k => $v) {
            $stmt->bindValue(":{$k}", $v);
        }
        $stmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return ['rows' => $stmt->fetchAll(), 'total' => $total];
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::connection()->prepare(
            'SELECT i.*, g.rate AS gst_rate FROM items i JOIN gst_rates g ON g.id = i.gst_rate_id WHERE i.id = :id'
        );
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function codeExists(string $code, ?int $excludeId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM items WHERE item_code = :code';
        $params = ['code' => $code];
        if ($excludeId !== null) {
            $sql .= ' AND id != :id';
            $params['id'] = $excludeId;
        }
        $stmt = Database::connection()->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public static function create(array $data, int $userId): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO items (item_code, name, description, hsn_sac, unit, price, gst_rate_id, is_active, created_by, updated_by)
             VALUES (:item_code, :name, :description, :hsn_sac, :unit, :price, :gst_rate_id, :is_active, :created_by, :updated_by)'
        );
        $stmt->execute([
            'item_code'   => $data['item_code'],
            'name'        => $data['name'],
            'description' => $data['description'] ?: null,
            'hsn_sac'     => $data['hsn_sac'] ?: null,
            'unit'        => $data['unit'],
            'price'       => $data['price'],
            'gst_rate_id' => $data['gst_rate_id'],
            'is_active'   => $data['is_active'] ? 1 : 0,
            'created_by'  => $userId,
            'updated_by'  => $userId,
        ]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data, int $userId): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE items SET item_code=:item_code, name=:name, description=:description, hsn_sac=:hsn_sac,
             unit=:unit, price=:price, gst_rate_id=:gst_rate_id, is_active=:is_active, updated_by=:uid
             WHERE id=:id'
        );
        $stmt->execute([
            'item_code'   => $data['item_code'],
            'name'        => $data['name'],
            'description' => $data['description'] ?: null,
            'hsn_sac'     => $data['hsn_sac'] ?: null,
            'unit'        => $data['unit'],
            'price'       => $data['price'],
            'gst_rate_id' => $data['gst_rate_id'],
            'is_active'   => $data['is_active'] ? 1 : 0,
            'uid'         => $userId,
            'id'          => $id,
        ]);
    }

    public static function delete(int $id): void
    {
        // Soft delete by convention (is_active=0) is safer given invoice_items
        // keeps a soft FK to items, but a true delete is allowed too since
        // invoice_items snapshots its own copy of the data and the FK is
        // ON DELETE SET NULL.
        $stmt = Database::connection()->prepare('DELETE FROM items WHERE id = :id');
        $stmt->execute(['id' => $id]);
    }

    /** Fast autocomplete search for the invoice item picker. */
    public static function search(string $q, int $limit = 15): array
    {
        $pdo = Database::connection();

        if ($q === '') {
            $stmt = $pdo->prepare(
                'SELECT i.id, i.item_code, i.name, i.hsn_sac, i.unit, i.price, g.rate AS gst_rate
                 FROM items i JOIN gst_rates g ON g.id = i.gst_rate_id
                 WHERE i.is_active = 1 ORDER BY i.name LIMIT :limit'
            );
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        }

        // FULLTEXT first (fast on large catalogs); fall back to LIKE for
        // short queries FULLTEXT would ignore (e.g. < min word length).
        $stmt = $pdo->prepare(
            "SELECT i.id, i.item_code, i.name, i.hsn_sac, i.unit, i.price, g.rate AS gst_rate
             FROM items i JOIN gst_rates g ON g.id = i.gst_rate_id
             WHERE i.is_active = 1 AND MATCH(i.item_code, i.name, i.hsn_sac) AGAINST (:q IN BOOLEAN MODE)
             LIMIT :limit"
        );
        $stmt->bindValue(':q', $q . '*');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll();

        if (!$rows) {
            $stmt = $pdo->prepare(
                "SELECT i.id, i.item_code, i.name, i.hsn_sac, i.unit, i.price, g.rate AS gst_rate
                 FROM items i JOIN gst_rates g ON g.id = i.gst_rate_id
                 WHERE i.is_active = 1 AND (i.item_code LIKE :q1 OR i.name LIKE :q2 OR i.hsn_sac LIKE :q3)
                 LIMIT :limit"
            );
            $stmt->bindValue(':q1', "%{$q}%");
            $stmt->bindValue(':q2', "%{$q}%");
            $stmt->bindValue(':q3', "%{$q}%");
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll();
        }

        return $rows;
    }
}

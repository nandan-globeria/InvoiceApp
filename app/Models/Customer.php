<?php

namespace App\Models;

use App\Database;
use PDO;

class Customer
{
    public static function paginated(string $q = '', string $status = 'active', int $page = 1, int $perPage = 25): array
    {
        $pdo = Database::connection();
        $where = [];
        $params = [];

        if ($status === 'active') {
            $where[] = 'is_active = 1';
        } elseif ($status === 'inactive') {
            $where[] = 'is_active = 0';
        }
        if ($q !== '') {
            $where[] = '(name LIKE :q1 OR gstin LIKE :q2 OR phone LIKE :q3 OR email LIKE :q4)';
            $params['q1'] = "%{$q}%";
            $params['q2'] = "%{$q}%";
            $params['q3'] = "%{$q}%";
            $params['q4'] = "%{$q}%";
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM customers {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $pdo->prepare("SELECT * FROM customers {$whereSql} ORDER BY name ASC LIMIT :limit OFFSET :offset");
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
        $stmt = Database::connection()->prepare('SELECT * FROM customers WHERE id = :id');
        $stmt->execute(['id' => $id]);
        return $stmt->fetch() ?: null;
    }

    public static function create(array $data, int $userId): int
    {
        $stmt = Database::connection()->prepare(
            'INSERT INTO customers (name, address, phone, email, gstin, pan, state, state_code, pincode, is_active, created_by, updated_by)
             VALUES (:name, :address, :phone, :email, :gstin, :pan, :state, :state_code, :pincode, :is_active, :created_by, :updated_by)'
        );
        $stmt->execute(self::params($data) + ['created_by' => $userId, 'updated_by' => $userId]);
        return (int) Database::connection()->lastInsertId();
    }

    public static function update(int $id, array $data, int $userId): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE customers SET name=:name, address=:address, phone=:phone, email=:email, gstin=:gstin, pan=:pan,
             state=:state, state_code=:state_code, pincode=:pincode, is_active=:is_active, updated_by=:uid WHERE id=:id'
        );
        $stmt->execute(self::params($data) + ['uid' => $userId, 'id' => $id]);
    }

    private static function params(array $data): array
    {
        return [
            'name'       => $data['name'],
            'address'    => $data['address'] ?: null,
            'phone'      => $data['phone'] ?: null,
            'email'      => $data['email'] ?: null,
            'gstin'      => $data['gstin'] ?: null,
            'pan'        => $data['pan'] ?: null,
            'state'      => $data['state'] ?: null,
            'state_code' => $data['state_code'] ?: null,
            'pincode'    => $data['pincode'] ?: null,
            'is_active'  => $data['is_active'] ? 1 : 0,
        ];
    }

    public static function search(string $q, int $limit = 15): array
    {
        $pdo = Database::connection();
        if ($q === '') {
            $stmt = $pdo->prepare('SELECT id, name, state, state_code, gstin FROM customers WHERE is_active = 1 ORDER BY name LIMIT :limit');
        } else {
            $stmt = $pdo->prepare(
                'SELECT id, name, state, state_code, gstin FROM customers
                 WHERE is_active = 1 AND (name LIKE :q1 OR gstin LIKE :q2) ORDER BY name LIMIT :limit'
            );
            $stmt->bindValue(':q1', "%{$q}%");
            $stmt->bindValue(':q2', "%{$q}%");
        }
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

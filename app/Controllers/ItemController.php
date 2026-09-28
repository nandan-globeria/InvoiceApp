<?php

namespace App\Controllers;

use App\Database;
use App\Middleware\Auth;
use App\Models\Item;
use App\Services\AuditLogger;

class ItemController
{
    public function index(): void
    {
        $q      = trim($_GET['q'] ?? '');
        $status = $_GET['status'] ?? 'active';
        $page   = max(1, (int) ($_GET['page'] ?? 1));

        $result   = Item::paginated($q, $status, $page);
        $gstRates = Database::connection()->query('SELECT id, rate, label FROM gst_rates WHERE is_active = 1 ORDER BY rate')->fetchAll();

        $editItem = null;
        if (!empty($_GET['edit'])) {
            $editItem = Item::find((int) $_GET['edit']);
        }
        $showNew = isset($_GET['new']);
        $error = $_SESSION['item_error'] ?? null;
        unset($_SESSION['item_error']);

        $pageTitle = 'Items';
        require __DIR__ . '/../views/layouts/app.php';
        require __DIR__ . '/../views/items/index.php';
        require __DIR__ . '/../views/layouts/app_footer.php';
    }

    public function store(): void
    {
        $data = $this->validate($_POST, null);
        $id = Item::create($data, (int) Auth::user()['id']);
        AuditLogger::log('item.create', 'item', $id, null, $data);

        header('Location: /items');
        exit;
    }

    public function update(int $id): void
    {
        $existing = Item::find($id);
        if (!$existing) {
            http_response_code(404);
            echo 'Item not found.';
            return;
        }

        $data = $this->validate($_POST, $id);
        Item::update($id, $data, (int) Auth::user()['id']);
        AuditLogger::log('item.update', 'item', $id, $existing, $data);

        header('Location: /items');
        exit;
    }

    public function destroy(int $id): void
    {
        $existing = Item::find($id);
        if ($existing) {
            Item::delete($id);
            AuditLogger::log('item.delete', 'item', $id, $existing, null);
        }
        header('Location: /items');
        exit;
    }

    public function search(): void
    {
        $q = trim($_GET['q'] ?? '');
        header('Content-Type: application/json');
        echo json_encode(['results' => Item::search($q)]);
    }

    /** Validates and returns clean data, or redirects back with an error and never returns. */
    private function validate(array $input, ?int $excludeId): array
    {
        $itemCode  = trim($input['item_code'] ?? '');
        $name      = trim($input['name'] ?? '');
        $unit      = trim($input['unit'] ?? '') ?: 'NOS';
        $price     = $input['price'] ?? null;
        $gstRateId = $input['gst_rate_id'] ?? null;

        $errors = [];
        if ($itemCode === '') $errors[] = 'Item Code is required.';
        if ($name === '') $errors[] = 'Item Name is required.';
        if (!is_numeric($price) || (float) $price < 0) $errors[] = 'Price must be a non-negative number.';
        if (!$gstRateId || !ctype_digit((string) $gstRateId)) $errors[] = 'GST Rate is required.';
        if ($itemCode !== '' && Item::codeExists($itemCode, $excludeId)) $errors[] = 'That Item Code is already in use.';

        if ($errors) {
            $_SESSION['item_error'] = implode(' ', $errors);
            header('Location: /items');
            exit;
        }

        return [
            'item_code'   => $itemCode,
            'name'        => $name,
            'description' => trim($input['description'] ?? ''),
            'hsn_sac'     => trim($input['hsn_sac'] ?? ''),
            'unit'        => $unit,
            'price'       => (float) $price,
            'gst_rate_id' => (int) $gstRateId,
            'is_active'   => !empty($input['is_active']),
        ];
    }
}

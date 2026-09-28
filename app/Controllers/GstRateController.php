<?php

namespace App\Controllers;

use App\Database;
use App\Services\AuditLogger;

class GstRateController
{
    public function index(): void
    {
        $rates = Database::connection()->query('SELECT * FROM gst_rates ORDER BY rate ASC')->fetchAll();
        $error = $_SESSION['gst_error'] ?? null;
        unset($_SESSION['gst_error']);

        $pageTitle = 'GST Rates';
        require __DIR__ . '/../views/layouts/app.php';
        require __DIR__ . '/../views/gst_rates/index.php';
        require __DIR__ . '/../views/layouts/app_footer.php';
    }

    public function store(): void
    {
        $rate  = $_POST['rate'] ?? null;
        $label = trim($_POST['label'] ?? '');

        if (!is_numeric($rate) || (float) $rate < 0 || (float) $rate > 100 || $label === '') {
            $_SESSION['gst_error'] = 'Please provide a valid rate (0-100) and label.';
            header('Location: /gst-rates');
            exit;
        }

        $pdo = Database::connection();
        $exists = $pdo->prepare('SELECT COUNT(*) FROM gst_rates WHERE rate = :rate');
        $exists->execute(['rate' => $rate]);
        if ((int) $exists->fetchColumn() > 0) {
            $_SESSION['gst_error'] = 'A GST rate with that percentage already exists.';
            header('Location: /gst-rates');
            exit;
        }

        $stmt = $pdo->prepare('INSERT INTO gst_rates (rate, label, is_active) VALUES (:rate, :label, 1)');
        $stmt->execute(['rate' => $rate, 'label' => $label]);
        AuditLogger::log('gst_rate.create', 'gst_rate', (int) $pdo->lastInsertId(), null, ['rate' => $rate, 'label' => $label]);

        header('Location: /gst-rates');
        exit;
    }

    public function update(int $id): void
    {
        $pdo = Database::connection();
        $find = $pdo->prepare('SELECT * FROM gst_rates WHERE id = :id');
        $find->execute(['id' => $id]);
        $existing = $find->fetch();
        if (!$existing) {
            http_response_code(404);
            echo 'GST rate not found.';
            return;
        }

        $isActive = !empty($_POST['is_active']) ? 1 : 0;
        $label    = trim($_POST['label'] ?? $existing['label']);

        $stmt = $pdo->prepare('UPDATE gst_rates SET label = :label, is_active = :is_active WHERE id = :id');
        $stmt->execute(['label' => $label, 'is_active' => $isActive, 'id' => $id]);
        AuditLogger::log('gst_rate.update', 'gst_rate', $id, $existing, ['label' => $label, 'is_active' => $isActive]);

        header('Location: /gst-rates');
        exit;
    }
}

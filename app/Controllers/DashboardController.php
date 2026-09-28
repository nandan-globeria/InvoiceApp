<?php

namespace App\Controllers;

use App\Database;

class DashboardController
{
    public function index(): void
    {
        $pdo = Database::connection();

        $stats = [];

        $stats['total_invoices'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM invoices WHERE status != 'draft'"
        )->fetchColumn();

        $stats['today_invoices'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM invoices WHERE status != 'draft' AND invoice_date = CURDATE()"
        )->fetchColumn();

        $stats['monthly_sales'] = (float) $pdo->query(
            "SELECT COALESCE(SUM(grand_total),0) FROM invoices
             WHERE status != 'draft' AND status != 'cancelled'
             AND YEAR(invoice_date) = YEAR(CURDATE()) AND MONTH(invoice_date) = MONTH(CURDATE())"
        )->fetchColumn();

        $stats['monthly_gst'] = (float) $pdo->query(
            "SELECT COALESCE(SUM(cgst_total + sgst_total + igst_total),0) FROM invoices
             WHERE status != 'draft' AND status != 'cancelled'
             AND YEAR(invoice_date) = YEAR(CURDATE()) AND MONTH(invoice_date) = MONTH(CURDATE())"
        )->fetchColumn();

        $stats['paid_amount'] = (float) $pdo->query(
            "SELECT COALESCE(SUM(amount_paid),0) FROM invoices WHERE status != 'draft' AND status != 'cancelled'"
        )->fetchColumn();

        $stats['outstanding_amount'] = (float) $pdo->query(
            "SELECT COALESCE(SUM(grand_total - amount_paid),0) FROM invoices
             WHERE status IN ('issued','partially_paid','overdue')"
        )->fetchColumn();

        $stats['overdue_count'] = (int) $pdo->query(
            "SELECT COUNT(*) FROM invoices
             WHERE status IN ('issued','partially_paid') AND due_date IS NOT NULL AND due_date < CURDATE()"
        )->fetchColumn();

        $recentInvoices = $pdo->query(
            "SELECT i.id, i.invoice_number, i.invoice_date, i.status, i.grand_total, c.name AS customer_name
             FROM invoices i JOIN customers c ON c.id = i.customer_id
             WHERE i.status != 'draft'
             ORDER BY i.created_at DESC LIMIT 10"
        )->fetchAll();

        $pageTitle = 'Dashboard';
        require __DIR__ . '/../views/layouts/app.php';
        require __DIR__ . '/../views/dashboard/index.php';
        require __DIR__ . '/../views/layouts/app_footer.php';
    }
}

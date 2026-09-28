<?php

namespace App\Controllers;

use App\Database;
use App\Middleware\Auth;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\CompanySettings;
use App\Services\AuditLogger;
use App\Services\InvoiceCalculator;

class InvoiceController
{
    public function index(): void
    {
        Invoice::refreshOverdueStatuses();

        $q      = trim($_GET['q'] ?? '');
        $status = $_GET['status'] ?? '';
        $page   = max(1, (int) ($_GET['page'] ?? 1));

        $result = Invoice::paginated($q, $status, $page);

        $pageTitle = 'Invoices';
        require __DIR__ . '/../views/layouts/app.php';
        require __DIR__ . '/../views/invoices/list.php';
        require __DIR__ . '/../views/layouts/app_footer.php';
    }

    public function create(): void
    {
        $settings = CompanySettings::get();
        $invoice  = null;
        $items    = [];
        $formAction = '/invoices';

        $pageTitle = 'Create Invoice';
        require __DIR__ . '/../views/layouts/app.php';
        require __DIR__ . '/../views/invoices/form.php';
        require __DIR__ . '/../views/layouts/app_footer.php';
    }

    public function edit(int $id): void
    {
        $invoice = Invoice::find($id);
        if (!$invoice) {
            http_response_code(404);
            echo 'Invoice not found.';
            return;
        }
        if ($invoice['status'] !== 'draft') {
            $_SESSION['invoice_error'] = 'Only draft invoices can be edited.';
            header('Location: /invoices/' . $id);
            exit;
        }

        $settings = CompanySettings::get();
        $items = Invoice::items($id);
        $formAction = '/invoices/' . $id;

        $pageTitle = 'Edit Invoice';
        require __DIR__ . '/../views/layouts/app.php';
        require __DIR__ . '/../views/invoices/form.php';
        require __DIR__ . '/../views/layouts/app_footer.php';
    }

    public function store(): void
    {
        $this->saveInvoice(null);
    }

    public function update(int $id): void
    {
        $existing = Invoice::find($id);
        if (!$existing) {
            http_response_code(404);
            echo 'Invoice not found.';
            return;
        }
        if ($existing['status'] !== 'draft') {
            $_SESSION['invoice_error'] = 'Only draft invoices can be edited.';
            header('Location: /invoices/' . $id);
            exit;
        }
        $this->saveInvoice($id);
    }

    private function saveInvoice(?int $invoiceId): void
    {
        $customerId = (int) ($_POST['customer_id'] ?? 0);
        $invoiceDate = trim($_POST['invoice_date'] ?? '');
        $dueDate = trim($_POST['due_date'] ?? '');
        $notes = trim($_POST['notes'] ?? '');
        $terms = trim($_POST['terms'] ?? '');
        $action = $_POST['action'] ?? 'draft'; // 'draft' | 'issue'

        $errors = [];
        if ($customerId <= 0) $errors[] = 'Please select a customer.';
        if ($invoiceDate === '' || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $invoiceDate)) $errors[] = 'Invoice date is required.';

        $lines = $this->buildValidatedLines($_POST, $errors);

        if ($errors) {
            $_SESSION['invoice_error'] = implode(' ', $errors);
            header('Location: ' . ($invoiceId ? "/invoices/{$invoiceId}/edit" : '/invoices/create'));
            exit;
        }

        $settings = CompanySettings::get();
        $prefix = $settings['invoice_prefix'] ?? 'INV';

        try {
            $savedId = Invoice::save(
                $invoiceId,
                $customerId,
                $invoiceDate,
                $dueDate ?: null,
                $lines,
                $notes,
                $terms,
                $action === 'issue',
                (int) Auth::user()['id'],
                $prefix
            );
        } catch (\Throwable $e) {
            $_SESSION['invoice_error'] = 'Could not save invoice: ' . $e->getMessage();
            header('Location: ' . ($invoiceId ? "/invoices/{$invoiceId}/edit" : '/invoices/create'));
            exit;
        }

        AuditLogger::log($invoiceId ? 'invoice.update' : 'invoice.create', 'invoice', $savedId, null, [
            'customer_id' => $customerId, 'action' => $action,
        ]);

        header('Location: /invoices/' . $savedId);
        exit;
    }

    /**
     * Re-derives item_code/name/hsn/unit/gst_rate from the items TABLE by item_id
     * (never trusts client-submitted values for these) — only rate/quantity/discount
     * are taken from the client, since per-invoice price overrides are legitimate.
     */
    private function buildValidatedLines(array $input, array &$errors): array
    {
        $itemIds   = $input['item_id'] ?? [];
        $rates     = $input['rate'] ?? [];
        $qtys      = $input['quantity'] ?? [];
        $discounts = $input['discount_amount'] ?? [];

        if (!$itemIds || !is_array($itemIds)) {
            $errors[] = 'Add at least one item to the invoice.';
            return [];
        }

        $pdo = Database::connection();
        $lines = [];

        foreach ($itemIds as $i => $itemId) {
            $itemId = (int) $itemId;
            if ($itemId <= 0) {
                continue; // skip blank trailing rows from the UI
            }

            $stmt = $pdo->prepare(
                'SELECT it.id, it.item_code, it.name, it.hsn_sac, it.unit, g.rate AS gst_rate
                 FROM items it JOIN gst_rates g ON g.id = it.gst_rate_id WHERE it.id = :id'
            );
            $stmt->execute(['id' => $itemId]);
            $item = $stmt->fetch();
            if (!$item) {
                $errors[] = "Item #{$itemId} no longer exists.";
                continue;
            }

            $rate = $rates[$i] ?? null;
            $qty  = $qtys[$i] ?? null;
            $disc = $discounts[$i] ?? 0;

            if (!is_numeric($rate) || (float) $rate < 0) {
                $errors[] = "Invalid rate for {$item['name']}.";
                continue;
            }
            if (!is_numeric($qty) || (float) $qty <= 0) {
                $errors[] = "Invalid quantity for {$item['name']}.";
                continue;
            }
            if (!is_numeric($disc) || (float) $disc < 0) {
                $disc = 0;
            }

            $lines[] = [
                'item_id'         => $item['id'],
                'item_code'       => $item['item_code'],
                'item_name'       => $item['name'],
                'hsn_sac'         => $item['hsn_sac'],
                'unit'            => $item['unit'],
                'rate'            => (float) $rate,
                'quantity'        => (float) $qty,
                'discount_amount' => (float) $disc,
                'gst_rate'        => (float) $item['gst_rate'], // server-authoritative, never client-supplied
            ];
        }

        if (!$lines && !$errors) {
            $errors[] = 'Add at least one item to the invoice.';
        }

        return $lines;
    }

    public function show(int $id): void
    {
        Invoice::refreshOverdueStatuses();

        $invoice = Invoice::find($id);
        if (!$invoice) {
            http_response_code(404);
            echo 'Invoice not found.';
            return;
        }
        $items = Invoice::items($id);
        $payments = Invoice::payments($id);
        $error = $_SESSION['invoice_error'] ?? null;
        unset($_SESSION['invoice_error']);

        $pageTitle = 'Invoice ' . ($invoice['invoice_number'] ?? '(Draft)');
        require __DIR__ . '/../views/layouts/app.php';
        require __DIR__ . '/../views/invoices/show.php';
        require __DIR__ . '/../views/layouts/app_footer.php';
    }

    public function issue(int $id): void
    {
        $invoice = Invoice::find($id);
        if (!$invoice || $invoice['status'] !== 'draft') {
            $_SESSION['invoice_error'] = 'Only draft invoices can be issued.';
            header('Location: /invoices/' . $id);
            exit;
        }

        $settings = CompanySettings::get();
        try {
            Invoice::issue($id, $settings['invoice_prefix'] ?? 'INV');
            AuditLogger::log('invoice.issue', 'invoice', $id, ['status' => 'draft'], ['status' => 'issued']);
        } catch (\Throwable $e) {
            $_SESSION['invoice_error'] = 'Could not issue invoice: ' . $e->getMessage();
        }

        header('Location: /invoices/' . $id);
        exit;
    }

    public function cancel(int $id): void
    {
        // Cancelling an issued invoice is restricted beyond the base 'invoices'
        // permission — accountants can create/manage invoices day-to-day but
        // cannot unilaterally cancel an already-issued one.
        $role = Auth::user()['role'] ?? '';
        if (!in_array($role, ['super_admin', 'admin'], true)) {
            http_response_code(403);
            require __DIR__ . '/../views/errors/403.php';
            return;
        }

        $invoice = Invoice::find($id);
        if (!$invoice || !in_array($invoice['status'], ['issued', 'partially_paid', 'overdue'], true)) {
            $_SESSION['invoice_error'] = 'Only issued invoices can be cancelled.';
            header('Location: /invoices/' . $id);
            exit;
        }

        Invoice::cancel($id, (int) Auth::user()['id']);
        AuditLogger::log('invoice.cancel', 'invoice', $id, ['status' => $invoice['status']], ['status' => 'cancelled']);

        header('Location: /invoices/' . $id);
        exit;
    }

    public function duplicate(int $id): void
    {
        try {
            $newId = Invoice::duplicate($id, (int) Auth::user()['id']);
            AuditLogger::log('invoice.duplicate', 'invoice', $newId, null, ['from_invoice_id' => $id]);
        } catch (\Throwable $e) {
            $_SESSION['invoice_error'] = 'Could not duplicate invoice: ' . $e->getMessage();
            header('Location: /invoices/' . $id);
            exit;
        }

        header('Location: /invoices/' . $newId . '/edit');
        exit;
    }

    public function pdf(int $id): void
    {
        $invoice = Invoice::find($id);
        if (!$invoice) {
            http_response_code(404);
            echo 'Invoice not found.';
            return;
        }
        $items = Invoice::items($id);
        $settings = CompanySettings::get();
        $autoPrint = isset($_GET['print']);

        require __DIR__ . '/../views/invoices/print.php';
    }

    /** Live totals preview — same InvoiceCalculator the authoritative save path uses. */
    public function calculatePreview(): void
    {
        header('Content-Type: application/json');

        $customerId = (int) ($_POST['customer_id'] ?? 0);
        $customer = $customerId ? Customer::find($customerId) : null;
        $settings = CompanySettings::get();

        $isIntraState = $customer && $customer['state_code'] && !empty($settings['state_code'])
            && $customer['state_code'] === $settings['state_code'];

        $errors = [];
        $lines = $this->buildValidatedLines($_POST, $errors);

        if (!$lines) {
            echo json_encode(['subtotal' => 0, 'discount_total' => 0, 'taxable_total' => 0,
                'cgst_total' => 0, 'sgst_total' => 0, 'igst_total' => 0, 'grand_total' => 0, 'is_intra_state' => (bool) $isIntraState]);
            return;
        }

        $result = InvoiceCalculator::calculate($lines, (bool) $isIntraState);
        $result['is_intra_state'] = (bool) $isIntraState;
        echo json_encode($result);
    }
}

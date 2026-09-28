<?php

namespace App\Models;

use App\Database;
use App\Services\InvoiceCalculator;
use App\Services\InvoiceNumberGenerator;
use PDO;

class Invoice
{
    public static function paginated(string $q = '', string $status = '', int $page = 1, int $perPage = 25): array
    {
        $pdo = Database::connection();
        $where = ["i.status != 'draft' OR i.created_by IS NOT NULL"]; // drafts included; adjust below if hiding drafts is desired
        $where = [];
        $params = [];

        if ($status !== '' && $status !== 'all') {
            $where[] = 'i.status = :status';
            $params['status'] = $status;
        }
        if ($q !== '') {
            $where[] = '(i.invoice_number LIKE :q1 OR c.name LIKE :q2)';
            $params['q1'] = "%{$q}%";
            $params['q2'] = "%{$q}%";
        }
        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $countStmt = $pdo->prepare("SELECT COUNT(*) FROM invoices i JOIN customers c ON c.id = i.customer_id {$whereSql}");
        $countStmt->execute($params);
        $total = (int) $countStmt->fetchColumn();

        $offset = max(0, ($page - 1) * $perPage);
        $stmt = $pdo->prepare(
            "SELECT i.*, c.name AS customer_name
             FROM invoices i JOIN customers c ON c.id = i.customer_id
             {$whereSql}
             ORDER BY i.created_at DESC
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
            'SELECT i.*, c.name AS customer_name, c.address AS customer_address, c.gstin AS customer_gstin,
                    c.state AS customer_state, c.state_code AS customer_state_code, c.pincode AS customer_pincode
             FROM invoices i JOIN customers c ON c.id = i.customer_id WHERE i.id = :id'
        );
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function items(int $invoiceId): array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM invoice_items WHERE invoice_id = :id ORDER BY sort_order ASC, id ASC');
        $stmt->execute(['id' => $invoiceId]);
        return $stmt->fetchAll();
    }

    public static function payments(int $invoiceId): array
    {
        $stmt = Database::connection()->prepare('SELECT * FROM invoice_payments WHERE invoice_id = :id ORDER BY payment_date DESC, id DESC');
        $stmt->execute(['id' => $invoiceId]);
        return $stmt->fetchAll();
    }

    /**
     * Creates (or re-saves, if $invoiceId given and still draft) an invoice with its
     * line items, recomputing all GST/totals server-side inside a transaction.
     * If $issue is true, assigns the invoice number and marks it 'issued'.
     *
     * @param array $lines Each: ['item_id'=>?int,'item_code','item_name','hsn_sac','unit','rate','quantity','discount_amount','gst_rate']
     * @return int the invoice id
     */
    public static function save(
        ?int $invoiceId,
        int $customerId,
        string $invoiceDate,
        ?string $dueDate,
        array $lines,
        string $notes,
        string $terms,
        bool $issue,
        int $userId,
        string $invoicePrefix
    ): int {
        $pdo = Database::connection();

        $customerStmt = $pdo->prepare('SELECT * FROM customers WHERE id = :id');
        $customerStmt->execute(['id' => $customerId]);
        $customer = $customerStmt->fetch();
        if (!$customer) {
            throw new \RuntimeException('Customer not found.');
        }

        $company = $pdo->query('SELECT * FROM company_settings WHERE id = 1')->fetch();
        $isIntraState = $company && $customer['state_code'] && $company['state_code']
            && $company['state_code'] === $customer['state_code'];

        $calc = InvoiceCalculator::calculate($lines, (bool) $isIntraState);

        $pdo->beginTransaction();
        try {
            if ($invoiceId === null) {
                $stmt = $pdo->prepare(
                    'INSERT INTO invoices (customer_id, invoice_date, due_date, status, subtotal, discount_total,
                        taxable_total, cgst_total, sgst_total, igst_total, grand_total, notes, terms, created_by, updated_by)
                     VALUES (:customer_id, :invoice_date, :due_date, :status, :subtotal, :discount_total,
                        :taxable_total, :cgst_total, :sgst_total, :igst_total, :grand_total, :notes, :terms, :created_by, :updated_by)'
                );
                $stmt->execute([
                    'customer_id'    => $customerId,
                    'invoice_date'   => $invoiceDate,
                    'due_date'       => $dueDate ?: null,
                    'status'         => 'draft',
                    'subtotal'       => $calc['subtotal'],
                    'discount_total' => $calc['discount_total'],
                    'taxable_total'  => $calc['taxable_total'],
                    'cgst_total'     => $calc['cgst_total'],
                    'sgst_total'     => $calc['sgst_total'],
                    'igst_total'     => $calc['igst_total'],
                    'grand_total'    => $calc['grand_total'],
                    'notes'          => $notes ?: null,
                    'terms'          => $terms ?: null,
                    'created_by'     => $userId,
                    'updated_by'     => $userId,
                ]);
                $invoiceId = (int) $pdo->lastInsertId();
            } else {
                // Only drafts may be re-saved with new lines; controller enforces this,
                // but re-check here too since this is the authoritative layer.
                $check = $pdo->prepare("SELECT status FROM invoices WHERE id = :id FOR UPDATE");
                $check->execute(['id' => $invoiceId]);
                $currentStatus = $check->fetchColumn();
                if ($currentStatus !== 'draft') {
                    throw new \RuntimeException('Only draft invoices can be edited.');
                }

                $stmt = $pdo->prepare(
                    'UPDATE invoices SET customer_id=:customer_id, invoice_date=:invoice_date, due_date=:due_date,
                        subtotal=:subtotal, discount_total=:discount_total, taxable_total=:taxable_total,
                        cgst_total=:cgst_total, sgst_total=:sgst_total, igst_total=:igst_total, grand_total=:grand_total,
                        notes=:notes, terms=:terms, updated_by=:updated_by
                     WHERE id=:id'
                );
                $stmt->execute([
                    'customer_id'    => $customerId,
                    'invoice_date'   => $invoiceDate,
                    'due_date'       => $dueDate ?: null,
                    'subtotal'       => $calc['subtotal'],
                    'discount_total' => $calc['discount_total'],
                    'taxable_total'  => $calc['taxable_total'],
                    'cgst_total'     => $calc['cgst_total'],
                    'sgst_total'     => $calc['sgst_total'],
                    'igst_total'     => $calc['igst_total'],
                    'grand_total'    => $calc['grand_total'],
                    'notes'          => $notes ?: null,
                    'terms'          => $terms ?: null,
                    'updated_by'     => $userId,
                    'id'             => $invoiceId,
                ]);

                $del = $pdo->prepare('DELETE FROM invoice_items WHERE invoice_id = :id');
                $del->execute(['id' => $invoiceId]);
            }

            $sort = 0;
            $itemStmt = $pdo->prepare(
                'INSERT INTO invoice_items (invoice_id, item_id, item_code, item_name, hsn_sac, unit, rate, quantity,
                    discount_amount, taxable_amount, gst_rate, cgst_amount, sgst_amount, igst_amount, line_total, sort_order)
                 VALUES (:invoice_id, :item_id, :item_code, :item_name, :hsn_sac, :unit, :rate, :quantity,
                    :discount_amount, :taxable_amount, :gst_rate, :cgst_amount, :sgst_amount, :igst_amount, :line_total, :sort_order)'
            );
            foreach ($calc['lines'] as $line) {
                $itemStmt->execute([
                    'invoice_id'       => $invoiceId,
                    'item_id'          => $line['item_id'] ?: null,
                    'item_code'        => $line['item_code'],
                    'item_name'        => $line['item_name'],
                    'hsn_sac'          => $line['hsn_sac'] ?: null,
                    'unit'             => $line['unit'],
                    'rate'             => $line['rate'],
                    'quantity'         => $line['quantity'],
                    'discount_amount'  => $line['discount_amount'] ?? 0,
                    'taxable_amount'   => $line['taxable_amount'],
                    'gst_rate'         => $line['gst_rate'],
                    'cgst_amount'      => $line['cgst_amount'],
                    'sgst_amount'      => $line['sgst_amount'],
                    'igst_amount'      => $line['igst_amount'],
                    'line_total'       => $line['line_total'],
                    'sort_order'       => $sort++,
                ]);
            }

            if ($issue) {
                self::issueWithinTransaction($pdo, $invoiceId, $invoicePrefix, $customer, $company);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        return $invoiceId;
    }

    private static function issueWithinTransaction(PDO $pdo, int $invoiceId, string $prefix, array $customer, array $company): void
    {
        $fy = InvoiceNumberGenerator::financialYearLabel();
        $number = InvoiceNumberGenerator::next($pdo, $prefix, $fy);

        $snapshot = json_encode([
            'name'       => $customer['name'],
            'address'    => $customer['address'],
            'gstin'      => $customer['gstin'],
            'state'      => $customer['state'],
            'state_code' => $customer['state_code'],
            'pincode'    => $customer['pincode'],
        ], JSON_UNESCAPED_UNICODE);

        $stmt = $pdo->prepare(
            "UPDATE invoices SET invoice_number = :num, status = 'issued', billing_snapshot = :snap, issued_at = NOW()
             WHERE id = :id"
        );
        $stmt->execute(['num' => $number, 'snap' => $snapshot, 'id' => $invoiceId]);
    }

    /** Issues an already-saved draft invoice (separate "Issue" action on an existing draft). */
    public static function issue(int $invoiceId, string $invoicePrefix): void
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare("SELECT * FROM invoices WHERE id = :id FOR UPDATE");
            $stmt->execute(['id' => $invoiceId]);
            $invoice = $stmt->fetch();
            if (!$invoice || $invoice['status'] !== 'draft') {
                throw new \RuntimeException('Only draft invoices can be issued.');
            }

            $customerStmt = $pdo->prepare('SELECT * FROM customers WHERE id = :id');
            $customerStmt->execute(['id' => $invoice['customer_id']]);
            $customer = $customerStmt->fetch();

            $company = $pdo->query('SELECT * FROM company_settings WHERE id = 1')->fetch();

            self::issueWithinTransaction($pdo, $invoiceId, $invoicePrefix, $customer, $company);
            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }
    }

    public static function cancel(int $invoiceId, int $userId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare(
            "UPDATE invoices SET status = 'cancelled', cancelled_at = NOW(), cancelled_by = :uid
             WHERE id = :id AND status IN ('issued','partially_paid','overdue')"
        );
        $stmt->execute(['uid' => $userId, 'id' => $invoiceId]);
    }

    public static function duplicate(int $invoiceId, int $userId): int
    {
        $pdo = Database::connection();
        $original = self::find($invoiceId);
        if (!$original) {
            throw new \RuntimeException('Invoice not found.');
        }
        $items = self::items($invoiceId);

        $lines = array_map(fn($it) => [
            'item_id'         => $it['item_id'],
            'item_code'       => $it['item_code'],
            'item_name'       => $it['item_name'],
            'hsn_sac'         => $it['hsn_sac'],
            'unit'            => $it['unit'],
            'rate'            => (float) $it['rate'],
            'quantity'        => (float) $it['quantity'],
            'discount_amount' => (float) $it['discount_amount'],
            'gst_rate'        => (float) $it['gst_rate'],
        ], $items);

        $company = $pdo->query('SELECT invoice_prefix FROM company_settings WHERE id = 1')->fetch();

        return self::save(
            null,
            (int) $original['customer_id'],
            date('Y-m-d'),
            null,
            $lines,
            $original['notes'] ?? '',
            $original['terms'] ?? '',
            false,
            $userId,
            $company['invoice_prefix'] ?? 'INV'
        );
    }

    /** Recomputes status from amount_paid vs grand_total and overdue-by-date. Called after recording a payment. */
    public static function recalculateStatus(int $invoiceId): void
    {
        $pdo = Database::connection();
        $stmt = $pdo->prepare('SELECT grand_total, amount_paid, status, due_date FROM invoices WHERE id = :id FOR UPDATE');
        $stmt->execute(['id' => $invoiceId]);
        $inv = $stmt->fetch();
        if (!$inv || !in_array($inv['status'], ['issued', 'partially_paid', 'overdue'], true)) {
            return;
        }

        $paid  = (float) $inv['amount_paid'];
        $total = (float) $inv['grand_total'];

        if ($paid >= $total - 0.005) {
            $newStatus = 'paid';
        } elseif ($paid > 0) {
            $newStatus = 'partially_paid';
        } elseif ($inv['due_date'] && $inv['due_date'] < date('Y-m-d')) {
            $newStatus = 'overdue';
        } else {
            $newStatus = 'issued';
        }

        $upd = $pdo->prepare('UPDATE invoices SET status = :status WHERE id = :id');
        $upd->execute(['status' => $newStatus, 'id' => $invoiceId]);
    }

    /** Batch-refreshes Overdue status for issued/partially_paid invoices past due_date. Safe to call on every list view. */
    public static function refreshOverdueStatuses(): void
    {
        $pdo = Database::connection();
        $pdo->exec(
            "UPDATE invoices SET status = 'overdue'
             WHERE status IN ('issued','partially_paid') AND due_date IS NOT NULL AND due_date < CURDATE()"
        );
    }
}

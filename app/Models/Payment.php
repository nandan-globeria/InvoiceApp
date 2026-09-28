<?php

namespace App\Models;

use App\Database;

class Payment
{
    /** Records a payment and updates the invoice's amount_paid, all inside one transaction. */
    public static function record(int $invoiceId, float $amount, string $paymentDate, string $method, string $reference, string $notes, int $userId): int
    {
        $pdo = Database::connection();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT grand_total, amount_paid, status FROM invoices WHERE id = :id FOR UPDATE');
            $stmt->execute(['id' => $invoiceId]);
            $invoice = $stmt->fetch();
            if (!$invoice || !in_array($invoice['status'], ['issued', 'partially_paid', 'overdue'], true)) {
                throw new \RuntimeException('Payments can only be recorded against issued invoices.');
            }

            $outstanding = (float) $invoice['grand_total'] - (float) $invoice['amount_paid'];
            if ($amount > $outstanding + 0.01) {
                throw new \RuntimeException('Payment amount exceeds the outstanding balance.');
            }

            $ins = $pdo->prepare(
                'INSERT INTO invoice_payments (invoice_id, amount, payment_date, payment_method, reference_no, notes, created_by)
                 VALUES (:invoice_id, :amount, :payment_date, :method, :reference, :notes, :uid)'
            );
            $ins->execute([
                'invoice_id'   => $invoiceId,
                'amount'       => $amount,
                'payment_date' => $paymentDate,
                'method'       => $method,
                'reference'    => $reference ?: null,
                'notes'        => $notes ?: null,
                'uid'          => $userId,
            ]);
            $paymentId = (int) $pdo->lastInsertId();

            $upd = $pdo->prepare('UPDATE invoices SET amount_paid = amount_paid + :amount WHERE id = :id');
            $upd->execute(['amount' => $amount, 'id' => $invoiceId]);

            $pdo->commit();
        } catch (\Throwable $e) {
            $pdo->rollBack();
            throw $e;
        }

        // Status recalculation reads its own fresh lock; fine to run just after commit.
        Invoice::recalculateStatus($invoiceId);

        return $paymentId;
    }
}

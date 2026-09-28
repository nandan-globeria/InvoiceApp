<?php

namespace App\Controllers;

use App\Middleware\Auth;
use App\Models\Payment;
use App\Services\AuditLogger;

class PaymentController
{
    public function store(int $invoiceId): void
    {
        $amount = $_POST['amount'] ?? null;
        $date   = trim($_POST['payment_date'] ?? '');
        $method = trim($_POST['payment_method'] ?? 'bank_transfer');
        $reference = trim($_POST['reference_no'] ?? '');

        if (!is_numeric($amount) || (float) $amount <= 0 || $date === '') {
            $_SESSION['invoice_error'] = 'Please provide a valid payment amount and date.';
            header('Location: /invoices/' . $invoiceId);
            exit;
        }

        try {
            $paymentId = Payment::record($invoiceId, (float) $amount, $date, $method, $reference, '', (int) Auth::user()['id']);
            AuditLogger::log('payment.create', 'invoice_payment', $paymentId, null, [
                'invoice_id' => $invoiceId, 'amount' => $amount,
            ]);
        } catch (\Throwable $e) {
            $_SESSION['invoice_error'] = $e->getMessage();
        }

        header('Location: /invoices/' . $invoiceId);
        exit;
    }
}

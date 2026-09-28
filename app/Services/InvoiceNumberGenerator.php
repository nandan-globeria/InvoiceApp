<?php

namespace App\Services;

use PDO;

/**
 * Generates the next invoice number for a given prefix + Indian financial
 * year (Apr–Mar). Must be called INSIDE the same DB transaction that
 * inserts/updates the invoice row, using SELECT ... FOR UPDATE to
 * serialize concurrent "Issue Invoice" clicks and guarantee no gaps
 * or duplicates.
 */
class InvoiceNumberGenerator
{
    public static function financialYearLabel(?\DateTimeInterface $date = null): string
    {
        $date = $date ?? new \DateTimeImmutable('now');
        $year = (int) $date->format('Y');
        $month = (int) $date->format('n');

        if ($month >= 4) {
            return $year . '-' . ($year + 1);
        }
        return ($year - 1) . '-' . $year;
    }

    /**
     * Must be run with an open PDO transaction ($pdo->beginTransaction() already called).
     */
    public static function next(PDO $pdo, string $prefix, string $financialYear): string
    {
        $stmt = $pdo->prepare(
            'SELECT id, last_number FROM invoice_sequences
             WHERE prefix = :prefix AND financial_year = :fy
             FOR UPDATE'
        );
        $stmt->execute(['prefix' => $prefix, 'fy' => $financialYear]);
        $row = $stmt->fetch();

        if ($row) {
            $next = (int) $row['last_number'] + 1;
            $upd = $pdo->prepare('UPDATE invoice_sequences SET last_number = :n WHERE id = :id');
            $upd->execute(['n' => $next, 'id' => $row['id']]);
        } else {
            $next = 1;
            $ins = $pdo->prepare(
                'INSERT INTO invoice_sequences (prefix, financial_year, last_number)
                 VALUES (:prefix, :fy, 1)'
            );
            $ins->execute(['prefix' => $prefix, 'fy' => $financialYear]);
        }

        // e.g. INV/2026-2027/000042
        return sprintf('%s/%s/%06d', $prefix, $financialYear, $next);
    }
}

<?php

namespace App\Services;

/**
 * The ONLY place invoice/GST totals are computed. Used identically by:
 *   - the live "preview totals" AJAX endpoint (POST /api/invoices/calculate)
 *   - the authoritative save/issue path (InvoiceController::store/issue)
 *
 * The browser may send its own computed totals for UX purposes, but they
 * are never trusted — this class recomputes everything from the raw
 * line inputs (rate, quantity, discount, gst_rate) every time.
 *
 * Rounding: round-half-up to 2 decimal places at the LINE level, then
 * totals are summed from already-rounded line values. This matches how
 * printed invoices are expected to reconcile (each line's numbers add
 * up to the line total; totals are sums of visible line numbers).
 */
class InvoiceCalculator
{
    /**
     * @param array $lines Each line: ['rate' => float, 'quantity' => float,
     *                      'discount_amount' => float, 'gst_rate' => float]
     * @param bool  $isIntraState true if customer.state_code === company.state_code
     *
     * @return array{
     *   lines: array,            // input lines enriched with computed amounts
     *   subtotal: float,
     *   discount_total: float,
     *   taxable_total: float,
     *   cgst_total: float,
     *   sgst_total: float,
     *   igst_total: float,
     *   grand_total: float
     * }
     */
    public static function calculate(array $lines, bool $isIntraState): array
    {
        $subtotal      = 0.0;
        $discountTotal = 0.0;
        $taxableTotal  = 0.0;
        $cgstTotal     = 0.0;
        $sgstTotal     = 0.0;
        $igstTotal     = 0.0;
        $grandTotal    = 0.0;

        $computedLines = [];

        foreach ($lines as $line) {
            $rate     = (float) $line['rate'];
            $qty      = (float) $line['quantity'];
            $discount = (float) ($line['discount_amount'] ?? 0);
            $gstRate  = (float) $line['gst_rate'];

            $gross   = self::round2($rate * $qty);
            $taxable = self::round2(max(0, $gross - $discount));

            if ($isIntraState) {
                $cgst = self::round2($taxable * ($gstRate / 2) / 100);
                $sgst = self::round2($taxable * ($gstRate / 2) / 100);
                $igst = 0.0;
            } else {
                $cgst = 0.0;
                $sgst = 0.0;
                $igst = self::round2($taxable * $gstRate / 100);
            }

            $lineTotal = self::round2($taxable + $cgst + $sgst + $igst);

            $subtotal      += $gross;
            $discountTotal += $discount;
            $taxableTotal  += $taxable;
            $cgstTotal     += $cgst;
            $sgstTotal     += $sgst;
            $igstTotal     += $igst;
            $grandTotal    += $lineTotal;

            $computedLines[] = $line + [
                'gross_amount'    => $gross,
                'taxable_amount'  => $taxable,
                'cgst_amount'     => $cgst,
                'sgst_amount'     => $sgst,
                'igst_amount'     => $igst,
                'line_total'      => $lineTotal,
            ];
        }

        return [
            'lines'          => $computedLines,
            'subtotal'       => self::round2($subtotal),
            'discount_total' => self::round2($discountTotal),
            'taxable_total'  => self::round2($taxableTotal),
            'cgst_total'     => self::round2($cgstTotal),
            'sgst_total'     => self::round2($sgstTotal),
            'igst_total'     => self::round2($igstTotal),
            'grand_total'    => self::round2($grandTotal),
        ];
    }

    public static function round2(float $value): float
    {
        return round($value, 2, PHP_ROUND_HALF_UP);
    }
}

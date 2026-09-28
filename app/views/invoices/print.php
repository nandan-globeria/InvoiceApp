<?php
/** @var array $invoice */
/** @var array $items */
/** @var array $settings */
/** @var bool $autoPrint */
$fmt = fn($n) => number_format((float) $n, 2);
$isIntraState = !empty($invoice['customer_state_code']) && !empty($settings['state_code'])
    && $invoice['customer_state_code'] === $settings['state_code'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Invoice <?= htmlspecialchars($invoice['invoice_number'] ?? 'Draft', ENT_QUOTES, 'UTF-8') ?></title>
<style>
  @page { size: A4; margin: 16mm 14mm; }
  * { box-sizing: border-box; }
  body { font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; margin: 0; }
  .no-print { background: #fffbeb; border: 1px solid #fde68a; padding: 10px 14px; margin-bottom: 16px; font-size: 13px; border-radius: 6px; }
  .header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #111; padding-bottom: 10px; margin-bottom: 14px; }
  .company-name { font-size: 20px; font-weight: bold; }
  .logo { max-height: 60px; margin-bottom: 6px; }
  .muted { color: #555; }
  .invoice-title { text-align: right; }
  .invoice-title h1 { margin: 0; font-size: 22px; letter-spacing: 1px; }
  .parties { display: flex; justify-content: space-between; margin-bottom: 16px; }
  .parties > div { width: 48%; }
  .parties h4 { margin: 0 0 4px; font-size: 12px; text-transform: uppercase; color: #555; }
  table.items { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
  table.items th, table.items td { border: 1px solid #ccc; padding: 6px 8px; font-size: 11px; text-align: left; }
  table.items th { background: #f2f2f2; }
  table.items td.num, table.items th.num { text-align: right; }
  .totals { width: 300px; margin-left: auto; }
  .totals div { display: flex; justify-content: space-between; padding: 3px 0; }
  .totals .grand { font-weight: bold; font-size: 14px; border-top: 1px solid #111; margin-top: 4px; padding-top: 6px; }
  .bank-terms { display: flex; justify-content: space-between; margin-top: 20px; }
  .bank-terms > div { width: 48%; font-size: 11px; }
  .footer { margin-top: 30px; text-align: center; font-size: 10px; color: #777; border-top: 1px solid #eee; padding-top: 10px; }
  tr { page-break-inside: avoid; }
  @media print { .no-print { display: none; } }
</style>
</head>
<body>

<?php if (!$autoPrint): ?>
<div class="no-print">
  This is the print-ready view. Use your browser's <strong>Print</strong> (Ctrl/Cmd+P) and choose
  <strong>"Save as PDF"</strong> as the destination to download it — that's what the "Print" button
  on the invoice page does automatically. A direct server-generated PDF (via Dompdf) can be added
  once Composer/Packagist access is available in your deployment environment; this print stylesheet
  is already what that PDF would be built from.
</div>
<?php endif; ?>

<div class="header">
  <div>
    <?php if (!empty($settings['logo_path'])): ?><img class="logo" src="<?= htmlspecialchars($settings['logo_path'], ENT_QUOTES, 'UTF-8') ?>" alt=""><br><?php endif; ?>
    <div class="company-name"><?= htmlspecialchars($settings['company_name'] ?? '', ENT_QUOTES, 'UTF-8') ?></div>
    <div class="muted"><?= nl2br(htmlspecialchars($settings['address'] ?? '', ENT_QUOTES, 'UTF-8')) ?></div>
    <div class="muted">
      <?= $settings['phone'] ? 'Phone: ' . htmlspecialchars($settings['phone'], ENT_QUOTES, 'UTF-8') . ' &nbsp;' : '' ?>
      <?= $settings['email'] ? 'Email: ' . htmlspecialchars($settings['email'], ENT_QUOTES, 'UTF-8') : '' ?>
    </div>
    <?php if (!empty($settings['gstin'])): ?><div class="muted">GSTIN: <?= htmlspecialchars($settings['gstin'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  </div>
  <div class="invoice-title">
    <h1>INVOICE</h1>
    <div><?= htmlspecialchars($invoice['invoice_number'] ?? '(Draft)', ENT_QUOTES, 'UTF-8') ?></div>
    <div class="muted">Date: <?= htmlspecialchars($invoice['invoice_date'], ENT_QUOTES, 'UTF-8') ?></div>
    <?php if ($invoice['due_date']): ?><div class="muted">Due: <?= htmlspecialchars($invoice['due_date'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  </div>
</div>

<div class="parties">
  <div>
    <h4>Bill To</h4>
    <div><strong><?= htmlspecialchars($invoice['customer_name'], ENT_QUOTES, 'UTF-8') ?></strong></div>
    <div><?= nl2br(htmlspecialchars($invoice['customer_address'] ?? '', ENT_QUOTES, 'UTF-8')) ?></div>
    <?php if ($invoice['customer_state']): ?><div><?= htmlspecialchars($invoice['customer_state'], ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($invoice['customer_state_code'], ENT_QUOTES, 'UTF-8') ?>)</div><?php endif; ?>
    <?php if ($invoice['customer_gstin']): ?><div>GSTIN: <?= htmlspecialchars($invoice['customer_gstin'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
  </div>
  <div style="text-align:right;">
    <h4>Place of Supply</h4>
    <div><?= $isIntraState ? 'Same state (CGST + SGST)' : 'Inter-state (IGST)' ?></div>
  </div>
</div>

<table class="items">
  <thead>
    <tr>
      <th>#</th><th>Item</th><th>HSN/SAC</th><th class="num">Qty</th><th class="num">Rate</th>
      <th class="num">Discount</th><th class="num">Taxable</th>
      <?php if ($isIntraState): ?><th class="num">CGST</th><th class="num">SGST</th><?php else: ?><th class="num">IGST</th><?php endif; ?>
      <th class="num">Total</th>
    </tr>
  </thead>
  <tbody>
    <?php foreach ($items as $i => $it): ?>
      <tr>
        <td><?= $i + 1 ?></td>
        <td><?= htmlspecialchars($it['item_name'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars($it['hsn_sac'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
        <td class="num"><?= rtrim(rtrim(number_format((float) $it['quantity'], 3), '0'), '.') ?> <?= htmlspecialchars($it['unit'], ENT_QUOTES, 'UTF-8') ?></td>
        <td class="num">₹<?= $fmt($it['rate']) ?></td>
        <td class="num">₹<?= $fmt($it['discount_amount']) ?></td>
        <td class="num">₹<?= $fmt($it['taxable_amount']) ?></td>
        <?php if ($isIntraState): ?>
          <td class="num">₹<?= $fmt($it['cgst_amount']) ?></td>
          <td class="num">₹<?= $fmt($it['sgst_amount']) ?></td>
        <?php else: ?>
          <td class="num">₹<?= $fmt($it['igst_amount']) ?></td>
        <?php endif; ?>
        <td class="num">₹<?= $fmt($it['line_total']) ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>

<div class="totals">
  <div><span>Subtotal</span><span>₹<?= $fmt($invoice['subtotal']) ?></span></div>
  <div><span>Discount</span><span>₹<?= $fmt($invoice['discount_total']) ?></span></div>
  <div><span>Taxable Amount</span><span>₹<?= $fmt($invoice['taxable_total']) ?></span></div>
  <?php if ($isIntraState): ?>
    <div><span>CGST</span><span>₹<?= $fmt($invoice['cgst_total']) ?></span></div>
    <div><span>SGST</span><span>₹<?= $fmt($invoice['sgst_total']) ?></span></div>
  <?php else: ?>
    <div><span>IGST</span><span>₹<?= $fmt($invoice['igst_total']) ?></span></div>
  <?php endif; ?>
  <div class="grand"><span>Grand Total</span><span>₹<?= $fmt($invoice['grand_total']) ?></span></div>
</div>

<div class="bank-terms">
  <div>
    <?php if (!empty($settings['bank_name']) || !empty($settings['upi_id'])): ?>
      <h4>Payment Details</h4>
      <?php if (!empty($settings['bank_name'])): ?><div>Bank: <?= htmlspecialchars($settings['bank_name'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
      <?php if (!empty($settings['bank_account_name'])): ?><div>Account Name: <?= htmlspecialchars($settings['bank_account_name'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
      <?php if (!empty($settings['bank_account_no'])): ?><div>Account No: <?= htmlspecialchars($settings['bank_account_no'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
      <?php if (!empty($settings['bank_ifsc'])): ?><div>IFSC: <?= htmlspecialchars($settings['bank_ifsc'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
      <?php if (!empty($settings['upi_id'])): ?><div>UPI: <?= htmlspecialchars($settings['upi_id'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php endif; ?>
  </div>
  <div>
    <?php if ($invoice['terms']): ?><h4>Terms &amp; Conditions</h4><div><?= nl2br(htmlspecialchars($invoice['terms'], ENT_QUOTES, 'UTF-8')) ?></div><?php endif; ?>
  </div>
</div>

<?php if ($invoice['notes']): ?><div style="margin-top:14px;font-size:11px;"><strong>Notes:</strong> <?= nl2br(htmlspecialchars($invoice['notes'], ENT_QUOTES, 'UTF-8')) ?></div><?php endif; ?>

<div class="footer">This is a computer-generated invoice.</div>

<?php if ($autoPrint): ?><script>window.onload = function () { window.print(); };</script><?php endif; ?>
</body>
</html>

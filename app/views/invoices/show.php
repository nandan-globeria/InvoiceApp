<?php
/** @var array $invoice */
/** @var array $items */
/** @var array $payments */
/** @var string|null $error */
use App\Middleware\Csrf;
use App\Middleware\Auth;

$fmt = fn($n) => number_format((float) $n, 2);
$isDraft = $invoice['status'] === 'draft';
$canCancel = in_array($invoice['status'], ['issued', 'partially_paid', 'overdue'], true);
$canRecordPayment = in_array($invoice['status'], ['issued', 'partially_paid', 'overdue'], true);
$outstanding = (float) $invoice['grand_total'] - (float) $invoice['amount_paid'];
$role = Auth::user()['role'] ?? '';
?>

<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

<div class="quick-actions">
  <?php if ($isDraft): ?>
    <a href="/invoices/<?= (int) $invoice['id'] ?>/edit" class="btn btn-secondary">Edit</a>
    <form method="post" action="/invoices/<?= (int) $invoice['id'] ?>/issue" style="display:inline" onsubmit="return confirm('Issue this invoice? It will be assigned a permanent invoice number and can no longer be freely edited.');">
      <?= Csrf::field() ?><button type="submit" class="btn btn-primary">Issue Invoice</button>
    </form>
  <?php endif; ?>

  <a href="/invoices/<?= (int) $invoice['id'] ?>/pdf?print=1" target="_blank" class="btn btn-secondary">Print</a>
  <a href="/invoices/<?= (int) $invoice['id'] ?>/pdf" target="_blank" class="btn btn-secondary">Download / View PDF-ready page</a>

  <form method="post" action="/invoices/<?= (int) $invoice['id'] ?>/duplicate" style="display:inline">
    <?= Csrf::field() ?><button type="submit" class="btn btn-secondary">Duplicate</button>
  </form>

  <?php if ($canCancel && in_array($role, ['super_admin', 'admin'], true)): ?>
    <form method="post" action="/invoices/<?= (int) $invoice['id'] ?>/cancel" style="display:inline" onsubmit="return confirm('Cancel this invoice? This cannot be undone.');">
      <?= Csrf::field() ?><button type="submit" class="btn btn-danger">Cancel Invoice</button>
    </form>
  <?php endif; ?>
</div>

<div class="d-flex flex-wrap gap-2">
  <div class="flex-grow-1 w-100" style="background:#fff;border:1px solid var(--color-border);border-radius:8px;padding:20px;margin-bottom:20px;">
    <div style="display:flex;justify-content:space-between;">
      <div>
        <h2 style="margin:0 0 4px;"><?= htmlspecialchars($invoice['invoice_number'] ?? '(Draft — not yet issued)', ENT_QUOTES, 'UTF-8') ?></h2>
        <div style="color:var(--color-text-muted);font-size:13px;">Bill to: <strong><?= htmlspecialchars($invoice['customer_name'], ENT_QUOTES, 'UTF-8') ?></strong></div>
        <?php if ($invoice['customer_gstin']): ?><div style="color:var(--color-text-muted);font-size:13px;">GSTIN: <?= htmlspecialchars($invoice['customer_gstin'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
      </div>
      <div style="text-align:right;">
        <span class="badge badge-<?= htmlspecialchars($invoice['status'], ENT_QUOTES, 'UTF-8') ?>"><?= ucfirst(str_replace('_', ' ', $invoice['status'])) ?></span>
        <div style="margin-top:6px;font-size:13px;">Date: <?= htmlspecialchars($invoice['invoice_date'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php if ($invoice['due_date']): ?><div style="font-size:13px;">Due: <?= htmlspecialchars($invoice['due_date'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
      </div>
    </div>
    <div class="table-responsive">
      <table class="item-row-table" style="margin-top:16px;">
        <thead class="bg-light"><tr><th>Item</th><th>HSN</th><th>Rate</th><th>Qty</th><th>Discount</th><th>Taxable</th><th>CGST</th><th>SGST</th><th>IGST</th><th>Total</th></tr></thead>
        <tbody>
          <?php foreach ($items as $it): ?>
            <tr>
              <td><?= htmlspecialchars($it['item_name'], ENT_QUOTES, 'UTF-8') ?> <span style="color:var(--color-text-muted)">(<?= htmlspecialchars($it['item_code'], ENT_QUOTES, 'UTF-8') ?>)</span></td>
              <td><?= htmlspecialchars($it['hsn_sac'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
              <td>₹<?= $fmt($it['rate']) ?></td>
              <td><?= rtrim(rtrim(number_format((float) $it['quantity'], 3), '0'), '.') ?></td>
              <td>₹<?= $fmt($it['discount_amount']) ?></td>
              <td>₹<?= $fmt($it['taxable_amount']) ?></td>
              <td>₹<?= $fmt($it['cgst_amount']) ?></td>
              <td>₹<?= $fmt($it['sgst_amount']) ?></td>
              <td>₹<?= $fmt($it['igst_amount']) ?></td>
              <td>₹<?= $fmt($it['line_total']) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <div class="totals-box ">
      <div><span>Subtotal</span><span>₹<?= $fmt($invoice['subtotal']) ?></span></div>
      <div><span>Discount</span><span>₹<?= $fmt($invoice['discount_total']) ?></span></div>
      <div><span>Taxable Amount</span><span>₹<?= $fmt($invoice['taxable_total']) ?></span></div>
      <div><span>CGST</span><span>₹<?= $fmt($invoice['cgst_total']) ?></span></div>
      <div><span>SGST</span><span>₹<?= $fmt($invoice['sgst_total']) ?></span></div>
      <div><span>IGST</span><span>₹<?= $fmt($invoice['igst_total']) ?></span></div>
      <div class="grand-total"><span>Grand Total</span><span>₹<?= $fmt($invoice['grand_total']) ?></span></div>
      <?php if (!$isDraft): ?>
        <div><span>Paid</span><span>₹<?= $fmt($invoice['amount_paid']) ?></span></div>
        <div><span>Outstanding</span><span>₹<?= $fmt($outstanding) ?></span></div>
      <?php endif; ?>
    </div>

    <?php if ($invoice['notes']): ?><div style="margin-top:14px;"><strong>Notes:</strong> <?= nl2br(htmlspecialchars($invoice['notes'], ENT_QUOTES, 'UTF-8')) ?></div><?php endif; ?>
    <?php if ($invoice['terms']): ?><div style="margin-top:8px;"><strong>Terms:</strong> <?= nl2br(htmlspecialchars($invoice['terms'], ENT_QUOTES, 'UTF-8')) ?></div><?php endif; ?>
  </div>

  <?php if ($canRecordPayment): ?>
  <div class="flex-shrink-0 w-100" style="background:#fff;border:1px solid var(--color-border);border-radius:8px;padding:18px;margin-bottom:20px;">
    <h3 style="margin-top:0;">Record Payment</h3>
    <form method="post" action="/invoices/<?= (int) $invoice['id'] ?>/payments" class="form-grid">
      <?= Csrf::field() ?>
      <div><label>Amount (outstanding: ₹<?= $fmt($outstanding) ?>)</label><input type="number" step="0.01" min="0.01" name="amount" required></div>
      <div><label>Date</label><input type="date" name="payment_date" value="<?= date('Y-m-d') ?>" required></div>
      <div>
        <label>Method</label>
        <select name="payment_method">
          <option value="bank_transfer">Bank Transfer</option>
          <option value="upi">UPI</option>
          <option value="cash">Cash</option>
          <option value="cheque">Cheque</option>
          <option value="card">Card</option>
          <option value="other">Other</option>
        </select>
      </div>
      <div><label>Reference No.</label><input name="reference_no"></div>
      <div class="form-full"><button type="submit" class="btn btn-primary">Record Payment</button></div>
    </form>
  </div>
  <?php endif; ?>
</div>

<?php if ($payments): ?>
<h3>Payment History</h3>
<table class="data-table" style="max-width:700px;">
  <thead><tr><th>Date</th><th>Amount</th><th>Method</th><th>Reference</th></tr></thead>
  <tbody>
    <?php foreach ($payments as $p): ?>
      <tr>
        <td><?= htmlspecialchars($p['payment_date'], ENT_QUOTES, 'UTF-8') ?></td>
        <td>₹<?= $fmt($p['amount']) ?></td>
        <td><?= htmlspecialchars(ucfirst(str_replace('_', ' ', $p['payment_method'])), ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= htmlspecialchars($p['reference_no'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>

<?php
/** @var array|null $invoice */
/** @var array $items */
/** @var array $settings */
/** @var string $formAction */
use App\Middleware\Csrf;

$error = $_SESSION['invoice_error'] ?? null;
unset($_SESSION['invoice_error']);

$today = date('Y-m-d');
$defaultDue = date('Y-m-d', strtotime('+15 days'));
?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

<form method="post" action="<?= htmlspecialchars($formAction, ENT_QUOTES, 'UTF-8') ?>" id="invoice-form">
  <?= Csrf::field() ?>
  <?php if ($invoice): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>

  <div class="form-grid" style="max-width:900px;">
    <div>
      <label>Customer</label>
      <select name="customer_id" id="customer_id" required>
        <option value="">Select customer...</option>
        <?php
        $customers = \App\Database::connection()->query('SELECT id, name, state_code FROM customers WHERE is_active = 1 ORDER BY name')->fetchAll();
        foreach ($customers as $c):
        ?>
          <option value="<?= (int) $c['id'] ?>" <?= (isset($invoice['customer_id']) && (int) $invoice['customer_id'] === (int) $c['id']) ? 'selected' : '' ?>><?= htmlspecialchars($c['name'], ENT_QUOTES, 'UTF-8') ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div></div>
    <div><label>Invoice Date</label><input type="date" name="invoice_date" required value="<?= htmlspecialchars($invoice['invoice_date'] ?? $today, ENT_QUOTES, 'UTF-8') ?>"></div>
    <div><label>Due Date</label><input type="date" name="due_date" value="<?= htmlspecialchars($invoice['due_date'] ?? $defaultDue, ENT_QUOTES, 'UTF-8') ?>"></div>
  </div>

  <div class="card mt-3">

    <div class="table-responsive">
      <table class="item-row-table mt-0 mb-0">
        <thead>
          <tr class="bg-light"><th style="width:30%">Item</th><th>HSN/SAC</th><th>Unit</th><th>GST</th><th>Rate</th><th>Qty</th><th>Discount</th><th></th></tr>
        </thead>
        <tbody id="item-rows"></tbody>
      </table>
    </div>

    <div class="card-body">
      <button type="button" id="add-row-btn" class="btn btn-secondary">+ Add Item</button>

      <template id="item-row-template">
        <tr>
          <td class="item-autocomplete-wrap">
            <input type="text" class="item-search-input" placeholder="Search item code or name..." autocomplete="off">
            <input type="hidden" name="item_id[]">
            <div class="item-autocomplete-results" style="display:none;"></div>
          </td>
          <td class="hsn-cell"></td>
          <td class="unit-cell"></td>
          <td class="gst-cell"></td>
          <td><input type="number" step="0.01" min="0" name="rate[]" style="width:100px;"></td>
          <td><input type="number" step="0.001" min="0" name="quantity[]" style="width:80px;" value="1"></td>
          <td><input type="number" step="0.01" min="0" name="discount_amount[]" style="width:90px;" value="0"></td>
          <td><button type="button" class="btn-link remove-row-btn" style="color:var(--color-danger)">Remove</button></td>
        </tr>
      </template>

      <div class="totals-box">
        <div><span>Subtotal</span><span id="t-subtotal">₹0.00</span></div>
        <div><span>Discount</span><span id="t-discount">₹0.00</span></div>
        <div><span>Taxable Amount</span><span id="t-taxable">₹0.00</span></div>
        <div><span>CGST</span><span id="t-cgst">₹0.00</span></div>
        <div><span>SGST</span><span id="t-sgst">₹0.00</span></div>
        <div><span>IGST</span><span id="t-igst">₹0.00</span></div>
        <div class="grand-total"><span>Grand Total</span><span id="t-grand">₹0.00</span></div>
      </div>
    </div>
  </div>

  <div class="form-grid" style="max-width:900px;margin-top:20px;">
    <div class="form-full"><label>Notes</label><textarea name="notes" rows="2"><?= htmlspecialchars($invoice['notes'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></div>
    <div class="form-full"><label>Terms &amp; Conditions</label><textarea name="terms" rows="3"><?= htmlspecialchars($invoice['terms'] ?? ($settings['default_terms'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></div>
  </div>

  <div style="margin-top:16px;">
    <button type="submit" name="action" value="draft" class="btn btn-secondary">Save as Draft</button>
    <button type="submit" name="action" value="issue" class="btn btn-primary">Issue Invoice</button>
  </div>
</form>

<script src="/assets/js/invoice-form.js"></script>
<script>
  (function () {
    var existing = <?= json_encode(array_map(function ($it) {
      return [
        'item_id'         => (int) $it['item_id'],
        'item_code'       => $it['item_code'],
        'item_name'       => $it['item_name'],
        'hsn_sac'         => $it['hsn_sac'],
        'unit'            => $it['unit'],
        'gst_rate'        => (float) $it['gst_rate'],
        'rate'            => (float) $it['rate'],
        'quantity'        => (float) $it['quantity'],
        'discount_amount' => (float) $it['discount_amount'],
      ];
    }, $items), JSON_UNESCAPED_UNICODE) ?>;

    if (existing.length) {
      existing.forEach(function (row) { window.__invoiceAddRow(row); });
      window.__invoiceRecalculate();
    } else {
      window.__invoiceAddRow(null);
    }
  })();
</script>

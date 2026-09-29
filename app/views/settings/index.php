<?php
/** @var array $settings */
/** @var string|null $error */
/** @var string|null $success */
use App\Middleware\Csrf;
use App\Support\IndianStates;
$s = $settings;
?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

<?php if (!empty($s['logo_path'])): ?>
  <div style="margin-bottom:16px;"><img src="<?= htmlspecialchars($s['logo_path'], ENT_QUOTES, 'UTF-8') ?>" alt="Company logo" style="max-height:70px;"></div>
<?php endif; ?>

<form method="post" action="/settings" enctype="multipart/form-data" class="" style="max-width:1800px;">
  <?= Csrf::field() ?>

  <div class="card mb-3">
    <div class="card-header bg-light">
      <div class="form-full"><h3>Company Details</h3></div>
    </div>
    <div class="card-body">
      <div class="form-grid" style="max-width:1800px;">
        <div class="form-full"><label>Company Name</label><input name="company_name" required value="<?= htmlspecialchars($s['company_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
        <div class="form-full"><label>Address</label><textarea name="address" rows="2"><?= htmlspecialchars($s['address'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></div>
        <div><label>Phone</label><input name="phone" value="<?= htmlspecialchars($s['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($s['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label>Website</label><input name="website" value="<?= htmlspecialchars($s['website'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label>Logo</label><input type="file" name="logo" accept="image/png,image/jpeg,image/svg+xml"></div>
      </div>
    </div>
  </div>
  <div class="card mb-3">
    <div class="card-header bg-light">
      <div class="form-full"><h3>Tax Details</h3></div>
    </div>
    <div class="card-body">
      <div class="form-grid" style="max-width:1800px;">
          <div><label>GSTIN</label><input name="gstin" value="<?= htmlspecialchars($s['gstin'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
          <div><label>PAN</label><input name="pan" value="<?= htmlspecialchars($s['pan'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
          <div>
            <label>State (this drives CGST+SGST vs IGST on every invoice)</label>
            <select name="state_code" onchange="this.form.state.value = this.options[this.selectedIndex].dataset.name" required>
              <option value="">Select state...</option>
              <?php foreach (IndianStates::LIST as $code => $name): ?>
                <option value="<?= $code ?>" data-name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" <?= (($s['state_code'] ?? '') === $code) ? 'selected' : '' ?>><?= $code ?> - <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></option>
              <?php endforeach; ?>
            </select>
            <input type="hidden" name="state" value="<?= htmlspecialchars($s['state'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
          </div>
          <div><label>Invoice Number Prefix</label><input name="invoice_prefix" value="<?= htmlspecialchars($s['invoice_prefix'] ?? 'INV', ENT_QUOTES, 'UTF-8') ?>"></div>
      </div>
    </div>
  </div>
  <div class="card mb-3">
    <div class="card-header bg-light">
      <div class="form-full"><h3>Bank / UPI Details (shown on invoices)</h3></div>
    </div>
    <div class="card-body">
      <div class="form-grid" style="max-width:1800px;">
        <div><label>Bank Name</label><input name="bank_name" value="<?= htmlspecialchars($s['bank_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label>Account Holder Name</label><input name="bank_account_name" value="<?= htmlspecialchars($s['bank_account_name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label>Account Number</label><input name="bank_account_no" value="<?= htmlspecialchars($s['bank_account_no'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label>IFSC</label><input name="bank_ifsc" value="<?= htmlspecialchars($s['bank_ifsc'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label>UPI ID</label><input name="upi_id" value="<?= htmlspecialchars($s['upi_id'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
      </div>
    </div>
  </div>
  <div class="card mb-3">
    <div class="card-header bg-light">
      <div class="form-full"><h3>Default Terms &amp; Conditions</h3></div>
    </div>
    <div class="card-body">
      <div class="form-grid" style="max-width:1800px;">
        <div class="form-full"><textarea name="default_terms" rows="4"><?= htmlspecialchars($s['default_terms'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></div>
      </div>
    </div>
  </div>




  <div class="form-full"><button type="submit" class="btn btn-primary">Save Settings</button></div>
</form>

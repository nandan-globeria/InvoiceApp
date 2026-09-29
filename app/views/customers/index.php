<?php
/** @var array $result */
/** @var array|null $editCustomer */
/** @var bool $showNew */
/** @var string|null $error */
/** @var string $q */
/** @var string $status */
use App\Middleware\Csrf;
use App\Support\IndianStates;

$c = $editCustomer ?? null;
$formOpen = $showNew || $c !== null;
?>

<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

<div class="quick-actions"><a href="/customers?new=1" class="btn btn-primary">+ New Customer</a></div>

<?php if ($formOpen): ?>
<form method="post" action="<?= $c ? '/customers/' . (int) $c['id'] : '/customers' ?>" style="max-width:600px;">
  <?= Csrf::field() ?>
  <?php if ($c): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
    <div class="card mb-3">
      <div class="card-header bg-light">
      <h3>Add Customer</h3>
      </div>
      <div class="card-body">
        <div class="form-grid" style="max-width:1800px;">
            <div class="form-full"><label>Customer / Company Name</label><input name="name" required value="<?= htmlspecialchars($c['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
  <div class="form-full"><label>Address</label><textarea name="address" rows="2"><?= htmlspecialchars($c['address'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></div>
  <div><label>Phone</label><input name="phone" value="<?= htmlspecialchars($c['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
  <div><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($c['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
  <div><label>GSTIN</label><input name="gstin" value="<?= htmlspecialchars($c['gstin'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
  <div><label>PAN</label><input name="pan" value="<?= htmlspecialchars($c['pan'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
  <div>
    <label>State</label>
    <select name="state_code" onchange="this.form.state.value = this.options[this.selectedIndex].dataset.name" required>
      <option value="">Select state...</option>
      <?php foreach (IndianStates::LIST as $code => $name): ?>
        <option value="<?= $code ?>" data-name="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" <?= (isset($c['state_code']) && $c['state_code'] === $code) ? 'selected' : '' ?>><?= $code ?> - <?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?></option>
      <?php endforeach; ?>
    </select>
    <input type="hidden" name="state" value="<?= htmlspecialchars($c['state'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
  </div>
  <div><label>PIN Code</label><input name="pincode" value="<?= htmlspecialchars($c['pincode'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
  <div><label><input type="checkbox" name="is_active" value="1" <?= (!isset($c) || $c['is_active']) ? 'checked' : '' ?> style="width:auto"> Active</label></div>

  <div class="form-full">
    <button type="submit" class="btn btn-primary"><?= $c ? 'Save Changes' : 'Create Customer' ?></button>
    <a href="/customers" class="btn btn-secondary">Cancel</a>
  </div>
        </div>
      </div>
    </div>
</form>
<?php endif; ?>

<form method="get" action="/customers" class="flex-wrap" style="margin-bottom:14px;display:flex;gap:10px;">
  <input type="text" name="q" placeholder="Search name, GSTIN, phone, email..." class="flex-grow-1" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" style="padding:8px 12px;border:1px solid var(--color-border);border-radius:8px;min-width:280px;">
  <select name="status" style="padding:8px 12px;border:1px solid var(--color-border);border-radius:8px;">
    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All</option>
  </select>
  <button type="submit" class="btn btn-secondary">Filter</button>
</form>

<div class="table-responsive">
  <table class="data-table">
    <thead><tr><th>Name</th><th>State</th><th>GSTIN</th><th>Phone</th><th>Email</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($result['rows'] as $row): ?>
        <tr>
          <td><?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($row['state'] ?? '', ENT_QUOTES, 'UTF-8') ?> <?= $row['state_code'] ? '(' . htmlspecialchars($row['state_code'], ENT_QUOTES, 'UTF-8') . ')' : '' ?></td>
          <td><?= htmlspecialchars($row['gstin'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($row['phone'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($row['email'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= $row['is_active'] ? '<span class="badge badge-paid">Active</span>' : '<span class="badge badge-cancelled">Inactive</span>' ?></td>
          <td><a href="/customers?edit=<?= (int) $row['id'] ?>">Edit</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$result['rows']): ?><tr><td colspan="7" class="empty-row">No customers found.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<p style="color:var(--color-text-muted);font-size:13px;margin-top:10px;"><?= (int) $result['total'] ?> customer(s) total.</p>

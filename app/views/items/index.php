<?php
/** @var array $result */
/** @var array $gstRates */
/** @var array|null $editItem */
/** @var bool $showNew */
/** @var string|null $error */
/** @var string $q */
/** @var string $status */
use App\Middleware\Csrf;

$fmt = fn($n) => number_format((float) $n, 2);
$formItem = $editItem ?? null;
$formOpen = $showNew || $formItem !== null;
?>

<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

<div class="quick-actions">
  <a href="/items?new=1" class="btn btn-primary">+ New Item</a>
</div>

<?php if ($formOpen): ?>
<form method="post" action="<?= $formItem ? '/items/' . (int) $formItem['id'] : '/items' ?>" style="max-width:600px;">
  <?= Csrf::field() ?>
  <?php if ($formItem): ?><input type="hidden" name="_method" value="PUT"><?php endif; ?>
  <div class="card mb-3">
    <div class="card-header bg-light">
    <h3>Add Item</h3>
    </div>
    <div class="card-body">
      <div class="form-grid" style="max-width:1800px;">
        <div><label>Item Code</label><input name="item_code" required value="<?= htmlspecialchars($formItem['item_code'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label>Item Name</label><input name="name" required value="<?= htmlspecialchars($formItem['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label>HSN/SAC</label><input name="hsn_sac" value="<?= htmlspecialchars($formItem['hsn_sac'] ?? '', ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label>Total Units</label><input name="unit" value="<?= htmlspecialchars($formItem['unit'] ?? 'NOS', ENT_QUOTES, 'UTF-8') ?>"></div>
        <div><label>Per Item Price</label><input name="price" type="number" step="0.01" min="0" required value="<?= htmlspecialchars((string) ($formItem['price'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></div>
        <div>
          <label>GST Rate</label>
          <select name="gst_rate_id" required>
            <?php foreach ($gstRates as $g): ?>
              <option value="<?= (int) $g['id'] ?>" <?= (isset($formItem['gst_rate_id']) && (int) $formItem['gst_rate_id'] === (int) $g['id']) ? 'selected' : '' ?>><?= htmlspecialchars($g['label'], ENT_QUOTES, 'UTF-8') ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-full"><label>Description</label><textarea name="description" rows="2"><?= htmlspecialchars($formItem['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea></div>
        <div><label><input type="checkbox" name="is_active" value="1" <?= (!isset($formItem) || $formItem['is_active']) ? 'checked' : '' ?> style="width:auto"> Active</label></div>
        <div class="form-full">
          <button type="submit" class="btn btn-primary"><?= $formItem ? 'Save Changes' : 'Create Item' ?></button>
          <a href="/items" class="btn btn-secondary">Cancel</a>
        </div>
      </div>
    </div>
  </div>
</form>
<?php endif; ?>

<form method="get" action="/items" class="flex-wrap" style="margin-bottom:14px;display:flex;gap:10px;">
  <input type="text" name="q" placeholder="Search code, name, HSN..." class="flex-grow-1" value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" style="padding:8px 12px;border:1px solid var(--color-border);border-radius:8px;min-width:260px;">
  <select name="status" style="padding:8px 12px;border:1px solid var(--color-border);border-radius:8px;">
    <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
    <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Inactive</option>
    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All</option>
  </select>
  <button type="submit" class="btn btn-secondary">Filter</button>
</form>

<div class="table-responsive">
  <table class="data-table">
    <thead><tr><th>Code</th><th>Name</th><th>HSN/SAC</th><th>Unit</th><th>Price</th><th>GST</th><th>Status</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($result['rows'] as $item): ?>
        <tr>
          <td><?= htmlspecialchars($item['item_code'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($item['name'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($item['hsn_sac'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($item['unit'], ENT_QUOTES, 'UTF-8') ?></td>
          <td>₹<?= $fmt($item['price']) ?></td>
          <td><?= $fmt($item['gst_rate']) ?>%</td>
          <td><?= $item['is_active'] ? '<span class="badge badge-paid">Active</span>' : '<span class="badge badge-cancelled">Inactive</span>' ?></td>
          <td>
            <a href="/items?edit=<?= (int) $item['id'] ?>">Edit</a>
            <form method="post" action="/items/<?= (int) $item['id'] ?>" style="display:inline" onsubmit="return confirm('Delete this item? This cannot be undone.');">
              <?= Csrf::field() ?>
              <input type="hidden" name="_method" value="DELETE">
              <button type="submit" class="btn-link" style="color:var(--color-danger)">Delete</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$result['rows']): ?><tr><td colspan="8" class="empty-row">No items found.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<p style="color:var(--color-text-muted);font-size:13px;margin-top:10px;"><?= (int) $result['total'] ?> item(s) total.</p>

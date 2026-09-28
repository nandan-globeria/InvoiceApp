<?php
/** @var array $rates */
/** @var string|null $error */
use App\Middleware\Csrf;
?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

<form method="post" action="/gst-rates" class="form-grid" style="background:#fff;border:1px solid var(--color-border);border-radius:8px;padding:18px;margin-bottom:24px;max-width:480px;">
  <?= Csrf::field() ?>
  <div><label>Rate (%)</label><input name="rate" type="number" step="0.01" min="0" max="100" required></div>
  <div><label>Label</label><input name="label" required placeholder="e.g. GST 18%"></div>
  <div class="form-full"><button type="submit" class="btn btn-primary">Add GST Rate</button></div>
</form>

<table class="data-table">
  <thead><tr><th>Rate</th><th>Label</th><th>Status</th><th></th></tr></thead>
  <tbody>
    <?php foreach ($rates as $r): ?>
      <tr>
        <td><?= number_format((float) $r['rate'], 2) ?>%</td>
        <td><?= htmlspecialchars($r['label'], ENT_QUOTES, 'UTF-8') ?></td>
        <td><?= $r['is_active'] ? '<span class="badge badge-paid">Active</span>' : '<span class="badge badge-cancelled">Inactive</span>' ?></td>
        <td>
          <form method="post" action="/gst-rates/<?= (int) $r['id'] ?>" style="display:inline-flex;gap:6px;align-items:center;">
            <?= Csrf::field() ?>
            <input type="hidden" name="_method" value="PUT">
            <input type="hidden" name="label" value="<?= htmlspecialchars($r['label'], ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="is_active" value="<?= $r['is_active'] ? 0 : 1 ?>">
            <button type="submit" class="btn-link"><?= $r['is_active'] ? 'Deactivate' : 'Activate' ?></button>
          </form>
        </td>
      </tr>
    <?php endforeach; ?>
  </tbody>
</table>
<p style="color:var(--color-text-muted);font-size:13px;margin-top:10px;">A rate's percentage can't be edited once created (items may already reference it) — deactivate it and add a new one instead if you need a different value.</p>

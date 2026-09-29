<?php
/** @var array $result */
/** @var string $q */
/** @var string $status */
$fmt = fn($n) => number_format((float) $n, 2);
?>
<div class="quick-actions"><a href="/invoices/create" class="btn btn-primary">+ Create Invoice</a></div>

<form method="get" action="/invoices" class="flex-wrap" style="margin-bottom:14px;display:flex;gap:10px;">
  <input type="text" name="q" class="flex-grow-1" placeholder="Search invoice # or customer..." value="<?= htmlspecialchars($q, ENT_QUOTES, 'UTF-8') ?>" style="padding:8px 12px;border:1px solid var(--color-border);border-radius:8px;min-width:280px;">
  <select name="status" style="padding:8px 12px;border:1px solid var(--color-border);border-radius:8px;">
    <option value="">All statuses</option>
    <?php foreach (['draft','issued','partially_paid','paid','overdue','cancelled'] as $s): ?>
      <option value="<?= $s ?>" <?= $status === $s ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $s)) ?></option>
    <?php endforeach; ?>
  </select>
  <button type="submit" class="btn btn-secondary">Filter</button>
</form>

<div class="table-responsive">
  <table class="data-table">
    <thead><tr><th>Invoice #</th><th>Customer</th><th>Date</th><th>Due</th><th>Status</th><th>Amount</th><th></th></tr></thead>
    <tbody>
      <?php foreach ($result['rows'] as $inv): ?>
        <tr>
          <td><a href="/invoices/<?= (int) $inv['id'] ?>"><?= htmlspecialchars($inv['invoice_number'] ?? '(Draft)', ENT_QUOTES, 'UTF-8') ?></a></td>
          <td><?= htmlspecialchars($inv['customer_name'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($inv['invoice_date'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($inv['due_date'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
          <td><span class="badge badge-<?= htmlspecialchars($inv['status'], ENT_QUOTES, 'UTF-8') ?>"><?= ucfirst(str_replace('_', ' ', $inv['status'])) ?></span></td>
          <td>₹<?= $fmt($inv['grand_total']) ?></td>
          <td><a href="/invoices/<?= (int) $inv['id'] ?>">View</a></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$result['rows']): ?><tr><td colspan="7" class="empty-row">No invoices found.</td></tr><?php endif; ?>
    </tbody>
  </table>
</div>
<p style="color:var(--color-text-muted);font-size:13px;margin-top:10px;"><?= (int) $result['total'] ?> invoice(s) total.</p>

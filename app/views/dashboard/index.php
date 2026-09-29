<?php
/** @var array $stats */
/** @var array $recentInvoices */
$fmt = fn($n) => number_format((float) $n, 2);
?>
<div class="quick-actions">
  <a href="/invoices/create" class="btn btn-primary">+ Create Invoice</a>
  <a href="/customers?new=1" class="btn btn-secondary">+ Add Customer</a>
  <a href="/items?new=1" class="btn btn-secondary">+ Add Item</a>
  <a href="/invoices" class="btn btn-secondary">View Invoices</a>
</div>

<div class="stat-grid">
  <div class="stat-card"><div class="stat-label">Total Invoices</div><div class="stat-value"><?= $stats['total_invoices'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Today's Invoices</div><div class="stat-value"><?= $stats['today_invoices'] ?></div></div>
  <div class="stat-card"><div class="stat-label">Monthly Sales</div><div class="stat-value">₹<?= $fmt($stats['monthly_sales']) ?></div></div>
  <div class="stat-card"><div class="stat-label">Monthly GST</div><div class="stat-value">₹<?= $fmt($stats['monthly_gst']) ?></div></div>
  <div class="stat-card"><div class="stat-label">Paid Amount</div><div class="stat-value">₹<?= $fmt($stats['paid_amount']) ?></div></div>
  <div class="stat-card"><div class="stat-label">Outstanding</div><div class="stat-value">₹<?= $fmt($stats['outstanding_amount']) ?></div></div>
  <div class="stat-card stat-card-warn"><div class="stat-label">Overdue Invoices</div><div class="stat-value"><?= $stats['overdue_count'] ?></div></div>
</div>

<h2>Recent Invoices</h2>
<div class="table-responsive">
  <table class="data-table">
    <thead>
      <tr><th>Invoice #</th><th>Customer</th><th>Date</th><th>Status</th><th>Amount</th></tr>
    </thead>
    <tbody>
      <?php foreach ($recentInvoices as $inv): ?>
        <tr>
          <td><a href="/invoices/<?= (int) $inv['id'] ?>"><?= htmlspecialchars($inv['invoice_number'] ?? '(draft)', ENT_QUOTES, 'UTF-8') ?></a></td>
          <td><?= htmlspecialchars($inv['customer_name'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><?= htmlspecialchars($inv['invoice_date'], ENT_QUOTES, 'UTF-8') ?></td>
          <td><span class="badge badge-<?= htmlspecialchars($inv['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($inv['status'], ENT_QUOTES, 'UTF-8') ?></span></td>
          <td>₹<?= $fmt($inv['grand_total']) ?></td>
        </tr>
      <?php endforeach; ?>
      <?php if (!$recentInvoices): ?>
        <tr><td colspan="5" class="empty-row">No invoices yet.</td></tr>
      <?php endif; ?>
    </tbody>
  </table>
</div>

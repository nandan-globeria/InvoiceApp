<?php
/**
 * Shared admin layout. Expects $pageTitle and $content (rendered HTML string)
 * to be set by the calling view before requiring this file — or simpler:
 * views include header.php ... content ... footer.php directly (see partials).
 */
use App\Middleware\Auth;

$user = Auth::user();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= htmlspecialchars($pageTitle ?? 'Invoice Admin', ENT_QUOTES, 'UTF-8') ?></title>
<link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="admin-body">
  <div class="admin-shell">
    <aside class="sidebar">
      <div class="sidebar-brand">Invoice Admin</div>
      <nav class="sidebar-nav">
        <a href="/dashboard">Dashboard</a>
        <a href="/invoices">Invoices</a>
        <a href="/customers">Customers</a>
        <a href="/items">Items</a>
        <?php if (\App\Middleware\Permission::can('gst')): ?><a href="/gst-rates">GST Rates</a><?php endif; ?>
        <?php if (\App\Middleware\Permission::can('settings')): ?><a href="/settings">Settings</a><?php endif; ?>
        <?php if (\App\Middleware\Permission::can('users')): ?><a href="/users">Admin Users</a><?php endif; ?>
      </nav>
    </aside>

    <div class="main-col">
      <header class="topbar">
        <div class="topbar-title"><?= htmlspecialchars($pageTitle ?? '', ENT_QUOTES, 'UTF-8') ?></div>
        <div class="topbar-user">
          <span><?= htmlspecialchars($user['name'] ?? '', ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($user['role'] ?? '', ENT_QUOTES, 'UTF-8') ?>)</span>
          <form method="post" action="/logout" style="display:inline">
            <?= \App\Middleware\Csrf::field() ?>
            <button type="submit" class="btn-link">Logout</button>
          </form>
        </div>
      </header>

      <main class="content">

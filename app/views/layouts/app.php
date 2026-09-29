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
<link rel="stylesheet" href="/assets/css/app.css?v1">
<link rel="shortcut icon" href="/assets/img/favicon.png" />
</head>
<body class="admin-body">
  <div class="admin-shell">
    <aside class="sidebar hide-sidebar" id="sidebar">
      <div class="sidebar-brand">
        <img
            src="/assets/img/logo.webp"
            alt="Company logo"
        >

        <button type="button" class="close-sidebar" onclick="hideSidebar()">
          <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-x-circle" viewBox="0 0 16 16">
            <path d="M8 15A7 7 0 1 1 8 1a7 7 0 0 1 0 14m0 1A8 8 0 1 0 8 0a8 8 0 0 0 0 16"/>
            <path d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708"/>
          </svg>
        </button>
      </div>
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
        <div class="d-flex items-center">
          <button type="button" class="toogle-sidebar" onclick="hideSidebar()">
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-list" viewBox="0 0 16 16">
              <path fill-rule="evenodd" d="M2.5 12a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5m0-4a.5.5 0 0 1 .5-.5h10a.5.5 0 0 1 0 1H3a.5.5 0 0 1-.5-.5"/>
            </svg>
          </button>
          <div class="topbar-title"><?= htmlspecialchars($pageTitle ?? '', ENT_QUOTES, 'UTF-8') ?></div>
        </div>
        <div class="topbar-user">
          <span><?= htmlspecialchars($user['name'] ?? '', ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars($user['role'] ?? '', ENT_QUOTES, 'UTF-8') ?>)</span>
          <form method="post" action="/logout" style="display:inline">
            <?= \App\Middleware\Csrf::field() ?>
            <button type="submit" class="btn-link">Logout</button>
          </form>
        </div>
      </header>

      <main class="content">

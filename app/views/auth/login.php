<?php
/** @var string|null $error */
use App\Middleware\Csrf;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Sign in — Invoice Admin</title>
<link rel="stylesheet" href="/assets/css/app.css">
</head>
<body class="auth-page">
  <div class="auth-card">
    <h1>Invoice Admin</h1>
    <p class="auth-subtitle">Sign in to continue</p>

    <?php if (!empty($error)): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" action="/login" novalidate>
      <?= Csrf::field() ?>
      <label for="email">Email</label>
      <input type="email" id="email" name="email" required autofocus autocomplete="username">

      <label for="password">Password</label>
      <input type="password" id="password" name="password" required autocomplete="current-password">

      <button type="submit" class="btn btn-primary btn-block">Sign in</button>
    </form>
  </div>
</body>
</html>

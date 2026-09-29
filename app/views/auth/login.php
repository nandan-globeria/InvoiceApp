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
<link rel="stylesheet" href="/assets/css/app.css?v1">
</head>
<body class="auth-page">
  <div class="auth-card">
    <div class="auth-img">
      <img src="/assets/img/logo-dark.png" alt="Company logo" >
    </div>
    <p class="auth-subtitle auth-separator">Sign in to continue</p>

    <?php if (!empty($error)): ?>
      <div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <form method="post" action="/login" novalidate>
      <?= Csrf::field() ?>
      <label for="email">Email</label>
      <input type="email" id="email" name="email" required autofocus autocomplete="username">

      <label for="password">Password</label>
      <div class="position-relative overflow-hidden">
        <input type="password" id="password" name="password" class="p-30" required autocomplete="current-password">
        <button class="pass-toggle" type="button" id="pass-toggle">
          <span class="open-eye">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-eye-fill" viewBox="0 0 16 16">
              <path d="M10.5 8a2.5 2.5 0 1 1-5 0 2.5 2.5 0 0 1 5 0"/>
              <path d="M0 8s3-5.5 8-5.5S16 8 16 8s-3 5.5-8 5.5S0 8 0 8m8 3.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7"/>
            </svg>
          </span>
          <span class="close-eye d-none">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor" class="bi bi-eye-slash-fill" viewBox="0 0 16 16">
              <path d="m10.79 12.912-1.614-1.615a3.5 3.5 0 0 1-4.474-4.474l-2.06-2.06C.938 6.278 0 8 0 8s3 5.5 8 5.5a7 7 0 0 0 2.79-.588M5.21 3.088A7 7 0 0 1 8 2.5c5 0 8 5.5 8 5.5s-.939 1.721-2.641 3.238l-2.062-2.062a3.5 3.5 0 0 0-4.474-4.474z"/>
              <path d="M5.525 7.646a2.5 2.5 0 0 0 2.829 2.829zm4.95.708-2.829-2.83a2.5 2.5 0 0 1 2.829 2.829zm3.171 6-12-12 .708-.708 12 12z"/>
            </svg>
          </span>
        </button>
      </div>

      <button type="submit" class="btn btn-primary btn-block">Sign in</button>
    </form>
  </div>

<script>
  let passToggle = document.getElementById("pass-toggle");
  let password = document.getElementById("password");
  let passvisible = false;

  passToggle.addEventListener("click",function(){
    passvisible = !passvisible;
    if (passvisible) {
      document.getElementsByClassName("open-eye")[0].classList.add("d-none");
      document.getElementsByClassName("close-eye")[0].classList.remove("d-none");
      password.type="text";
    } else {
      document.getElementsByClassName("open-eye")[0].classList.remove("d-none");
      document.getElementsByClassName("close-eye")[0].classList.add("d-none");
      password.type="password";
    }

  })
</script>
</body>
</html>

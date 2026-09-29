<?php
/** @var array $users */
/** @var string|null $error */
/** @var string|null $success */
use App\Middleware\Csrf;
use App\Middleware\Auth;

$me = Auth::user();
?>
<?php if ($error): ?><div class="alert alert-error"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
<?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>

<h3>Add Admin User</h3>
<form method="post" action="/users" class="form-grid" style="background:#fff;border:1px solid var(--color-border);border-radius:8px;padding:18px;margin-bottom:24px;max-width:600px;">
  <?= Csrf::field() ?>
  <div><label>Name</label><input name="name" required></div>
  <div><label>Email</label><input type="email" name="email" required></div>
  <div>
    <label>Password (min 10 chars)</label>
    <div class="position-relative overflow-hidden">
      <input type="password" id="password" name="password" class="p-30" required minlength="10">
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
  </div>
  <div>
    <label>Role</label>
    <select name="role">
      <option value="accountant">Accountant</option>
      <option value="admin">Admin</option>
      <option value="super_admin">Super Admin</option>
    </select>
  </div>
  <div class="form-full"><button type="submit" class="btn btn-primary">Create User</button></div>
</form>

<h3>Existing Users</h3>
<div class="table-responsive">
  <table class="data-table">
    <thead><tr><th>Name</th><th>Email</th><th>Role</th><th>Status</th><th>Last Login</th><th>Update</th></tr></thead>
    <tbody>
      <?php foreach ($users as $u): ?>
        <tr>
          <td><?= htmlspecialchars($u['name'], ENT_QUOTES, 'UTF-8') ?> <?= (int) $u['id'] === (int) $me['id'] ? '(you)' : '' ?></td>
          <td><?= htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8') ?></td>
          <td>
            <form method="post" action="/users/<?= (int) $u['id'] ?>" style="display:flex;gap:6px;align-items:center;">
              <?= Csrf::field() ?>
              <input type="hidden" name="_method" value="PUT">
              <select name="role" style="padding:4px;">
                <?php foreach (['accountant', 'admin', 'super_admin'] as $r): ?>
                  <option value="<?= $r ?>" <?= $u['role'] === $r ? 'selected' : '' ?>><?= ucfirst(str_replace('_', ' ', $r)) ?></option>
                <?php endforeach; ?>
              </select>
          </td>
          <td>
              <label style="font-weight:normal;"><input type="checkbox" name="is_active" value="1" style="width:auto" <?= $u['is_active'] ? 'checked' : '' ?>> Active</label>
          </td>
          <td><?= $u['last_login_at'] ? htmlspecialchars($u['last_login_at'], ENT_QUOTES, 'UTF-8') : '—' ?></td>
          <td>
              <input type="password" name="new_password" placeholder="New password (optional)" style="width:150px;padding:4px;">
              <button type="submit" class="btn-link">Save</button>
            </form>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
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
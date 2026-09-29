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
  <div><label>Password (min 10 chars)</label><input type="password" name="password" required minlength="10"></div>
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

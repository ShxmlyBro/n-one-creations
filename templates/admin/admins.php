<div class="admin-cols">
  <div class="panel">
    <h2 class="panel-title">People who can log in</h2>
    <ul class="admin-list">
      <?php foreach ($admins as $a): $self = (int) $a['id'] === (int) $user['id']; ?>
      <li class="<?= $a['is_active'] ? '' : 'is-inactive' ?>">
        <div>
          <strong><?= e($a['name']) ?></strong><?= $self ? ' <span class="badge badge-completed">You</span>' : '' ?><?= $a['is_active'] ? '' : ' <span class="badge badge-cancelled">Deactivated</span>' ?><?= $a['must_change_password'] ? ' <span class="badge badge-pending">Temporary password</span>' : '' ?>
          <br><small class="muted"><?= e($a['email']) ?> &middot; last login <?= $a['last_login_at'] ? e(date('j M Y, g:i a', strtotime($a['last_login_at']))) : 'never' ?></small>
        </div>
        <?php if (!$self): ?>
        <div class="admin-actions">
          <form method="post" action="/admin/admins/<?= (int) $a['id'] ?>">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <button class="btn btn-outline btn-sm<?= $a['is_active'] ? ' btn-danger' : '' ?>" name="action" value="<?= $a['is_active'] ? 'deactivate' : 'activate' ?>"><?= $a['is_active'] ? 'Deactivate' : 'Re-activate' ?></button>
          </form>
          <details class="reset-box">
            <summary class="btn btn-outline btn-sm">Reset password</summary>
            <form method="post" action="/admin/admins/<?= (int) $a['id'] ?>">
              <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
              <input type="hidden" name="action" value="reset">
              <label class="field"><span>New temporary password</span><input type="text" name="password" minlength="10" autocomplete="off" required></label>
              <button class="btn btn-primary btn-sm" type="submit">Set password</button>
            </form>
          </details>
        </div>
        <?php endif; ?>
      </li>
      <?php endforeach; ?>
    </ul>
  </div>
  <form class="panel" method="post" action="/admin/admins" novalidate>
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <h2 class="panel-title">Add an admin</h2>
    <p class="muted">Choose a temporary password and share it with them privately. They will be asked to change it when they first log in.</p>
    <label class="field"><span>Name</span><input type="text" name="name" value="<?= e($old['name'] ?? '') ?>" maxlength="80" required<?= isset($errors['name']) ? ' aria-invalid="true"' : '' ?>><?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?></label>
    <label class="field"><span>Email</span><input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" maxlength="160" required<?= isset($errors['email']) ? ' aria-invalid="true"' : '' ?>><?php if (isset($errors['email'])): ?><p class="field-error"><?= e($errors['email']) ?></p><?php endif; ?></label>
    <label class="field"><span>Temporary password <em class="opt">at least 10 characters</em></span><input type="text" name="password" autocomplete="off" required<?= isset($errors['password']) ? ' aria-invalid="true"' : '' ?>><?php if (isset($errors['password'])): ?><p class="field-error"><?= e($errors['password']) ?></p><?php endif; ?></label>
    <div class="btn-row"><button class="btn btn-primary" type="submit"><?= icon('plus') ?>Add admin</button></div>
  </form>
</div>

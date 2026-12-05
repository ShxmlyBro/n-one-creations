<form class="panel narrow-panel" method="post" novalidate>
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <?php if ($user['must_change_password']): ?><div class="notice"><strong>Choose your own password.</strong> You are using a temporary password set by another admin.</div><?php endif; ?>
  <label class="field"><span>Your name</span><input type="text" name="name" value="<?= e($user['name']) ?>" maxlength="80" required<?= isset($errors['name']) ? ' aria-invalid="true"' : '' ?>><?php if (isset($errors['name'])): ?><p class="field-error"><?= e($errors['name']) ?></p><?php endif; ?></label>
  <label class="field"><span>Email</span><input type="email" value="<?= e($user['email']) ?>" disabled><small class="field-help">Ask another admin if your email needs to change.</small></label>
  <h2 class="panel-title">Change password</h2>
  <?php foreach (['current_password' => 'Current password', 'new_password' => 'New password (at least 10 characters)', 'confirm_password' => 'Repeat new password'] as $k => $label): ?>
  <label class="field"><span><?= e($label) ?></span><input type="password" name="<?= $k ?>" autocomplete="<?= $k === 'current_password' ? 'current-password' : 'new-password' ?>"<?= isset($errors[$k]) ? ' aria-invalid="true"' : '' ?>><?php if (isset($errors[$k])): ?><p class="field-error"><?= e($errors[$k]) ?></p><?php endif; ?></label>
  <?php endforeach; ?>
  <div class="btn-row"><button class="btn btn-primary" type="submit">Save</button></div>
</form>

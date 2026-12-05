<?php
$inv = fn (string $k) => isset($errors[$k]) ? ' aria-invalid="true"' : '';
$msg = fn (string $k) => isset($errors[$k]) ? '<p class="field-error">' . e($errors[$k]) . '</p>' : '';
?>
<p class="back-link"><a href="/admin/bookings">&larr; All bookings</a></p>
<form class="panel narrow-panel" method="post" novalidate>
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <p class="muted">For bookings taken by phone or WhatsApp. You can choose any day that has no other booking.</p>
  <?php if ($formError): ?><div class="alert alert-error" role="alert"><?= e($formError) ?></div><?php endif; ?>
  <div class="form-grid">
    <label class="field"><span>Date</span><input type="date" name="date" value="<?= e(old($old, 'date')) ?>" required<?= $inv('date') ?>><?= $msg('date') ?></label>
    <label class="field"><span>Start time</span>
      <select name="time"<?= $inv('time') ?>>
        <option value="">Choose a time</option>
        <?php foreach ($slots as $s): ?><option value="<?= e($s) ?>" <?= old($old, 'time') === $s ? 'selected' : '' ?>><?= e(Availability::slotLabel($s)) ?></option><?php endforeach; ?>
      </select><?= $msg('time') ?>
    </label>
    <label class="field"><span>Customer name</span><input type="text" name="name" value="<?= e(old($old, 'name')) ?>" maxlength="80" required<?= $inv('name') ?>><?= $msg('name') ?></label>
    <label class="field"><span>Phone / WhatsApp</span><input type="tel" name="phone" value="<?= e(old($old, 'phone')) ?>" maxlength="20" required<?= $inv('phone') ?>><?= $msg('phone') ?></label>
    <label class="field"><span>Email <em class="opt">optional</em></span><input type="email" name="email" value="<?= e(old($old, 'email')) ?>" maxlength="160"<?= $inv('email') ?>><?= $msg('email') ?></label>
    <label class="field"><span>District</span>
      <select name="district" required<?= $inv('district') ?>>
        <option value="">Choose a district</option>
        <?php foreach (site('districts') as $d): ?><option value="<?= e($d) ?>" <?= old($old, 'district') === $d ? 'selected' : '' ?>><?= e($d) ?></option><?php endforeach; ?>
      </select><?= $msg('district') ?>
    </label>
    <label class="field field-wide"><span>Address of the wall</span><textarea name="address" rows="2" maxlength="300" required<?= $inv('address') ?>><?= e(old($old, 'address')) ?></textarea><?= $msg('address') ?></label>
    <label class="field"><span>Wall area (sq ft) <em class="opt">optional</em></span><input type="text" name="area" value="<?= e(old($old, 'area')) ?>" inputmode="decimal"<?= $inv('area') ?>><?= $msg('area') ?></label>
    <label class="field"><span>Transport cost (Rs.) <em class="opt">optional</em></span><input type="text" name="transport" value="<?= e(old($old, 'transport')) ?>" inputmode="numeric"<?= $inv('transport') ?>><?= $msg('transport') ?></label>
    <label class="field field-wide"><span>Notes <em class="opt">optional</em></span><textarea name="notes" rows="2" maxlength="1000"><?= e(old($old, 'notes')) ?></textarea></label>
    <fieldset class="field-wide choice-group">
      <legend>Status</legend>
      <div class="choices">
        <label class="choice"><input type="radio" name="status" value="confirmed" <?= old($old, 'status') !== 'pending' ? 'checked' : '' ?>><span>Confirmed</span></label>
        <label class="choice"><input type="radio" name="status" value="pending" <?= old($old, 'status') === 'pending' ? 'checked' : '' ?>><span>Waiting</span></label>
      </div>
    </fieldset>
  </div>
  <label class="check"><input type="checkbox" name="notify" value="1" <?= old($old, 'notify') ? 'checked' : '' ?>> Email the confirmation to the customer (if confirmed and an email is given)</label>
  <div class="btn-row"><button class="btn btn-primary" type="submit"><?= icon('plus') ?>Add booking</button></div>
</form>

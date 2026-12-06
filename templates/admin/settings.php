<?php
$weekdays = ['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
$val = function (string $key) use ($old) {
    $name = str_replace('.', '__', $key);
    if ($old !== null) {
        return $old[$name] ?? ($key === 'booking.open_weekdays' ? [] : '');
    }
    return Settings::formValue($key);
};
?>
<form class="settings-form" method="post" novalidate>
  <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
  <?php foreach (Settings::fields() as $group => $fields): ?>
  <section class="panel">
    <h2 class="panel-title"><?= e($group) ?></h2>
    <?php if ($group === 'Website text in Sinhala'): ?><p class="muted">Shown when a visitor switches the website to Sinhala. If you change the English website text, update the Sinhala here too.</p><?php endif; ?>
    <div class="form-grid">
    <?php foreach ($fields as $key => $f):
        $name = str_replace('.', '__', $key);
        $err = $errors[$name] ?? null;
        $inv = $err ? ' aria-invalid="true"' : '';
        $v = $val($key);
        $wide = in_array($f['type'], ['textarea', 'weekdays'], true) || ($f['max'] ?? 0) > 100;
        $la = str_starts_with($key, 'si.') ? ' lang="si"' : '';
    ?>
      <?php if ($f['type'] === 'weekdays'): ?>
      <fieldset class="field-wide choice-group">
        <legend><?= e($f['label']) ?></legend>
        <div class="choices">
          <?php foreach ($weekdays as $i => $d): ?>
          <label class="choice"><input type="checkbox" name="<?= $name ?>[]" value="<?= $i ?>" <?= in_array((string) $i, array_map('strval', (array) $v), true) ? 'checked' : '' ?>><span><?= $d ?></span></label>
          <?php endforeach; ?>
        </div>
        <?php if ($err): ?><p class="field-error"><?= e($err) ?></p><?php endif; ?>
      </fieldset>
      <?php else: ?>
      <label class="field<?= $wide ? ' field-wide' : '' ?>">
        <span><?= e($f['label']) ?></span>
        <?php if ($f['type'] === 'textarea'): ?>
          <textarea name="<?= $name ?>" rows="2" maxlength="<?= (int) $f['max'] ?>"<?= $inv ?><?= $la ?>><?= e((string) $v) ?></textarea>
        <?php elseif ($f['type'] === 'select'): ?>
          <select name="<?= $name ?>"<?= $inv ?>>
            <?php foreach ($f['options'] as $ov => $ol): ?><option value="<?= $ov ?>" <?= (string) $v === (string) $ov ? 'selected' : '' ?>><?= e($ol) ?></option><?php endforeach; ?>
          </select>
        <?php else: ?>
          <input type="<?= ['int' => 'number', 'time' => 'time', 'email' => 'email', 'url' => 'url', 'facebook' => 'url', 'phone' => 'tel'][$f['type']] ?? 'text' ?>" name="<?= $name ?>" value="<?= e((string) $v) ?>"
            <?= isset($f['min']) ? 'min="' . (int) $f['min'] . '" max="' . (int) $f['max'] . '"' : '' ?> <?= $f['type'] === 'text' ? 'maxlength="' . (int) $f['max'] . '"' : '' ?><?= $inv ?><?= $la ?>>
        <?php endif; ?>
        <?php if ($err): ?><p class="field-error"><?= e($err) ?></p><?php endif; ?>
      </label>
      <?php endif; ?>
    <?php endforeach; ?>
    </div>
  </section>
  <?php endforeach; ?>
  <div class="sticky-save"><button class="btn btn-primary btn-lg" type="submit">Save settings</button></div>
</form>

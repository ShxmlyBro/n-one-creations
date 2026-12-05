<?php
/**
 * Date + start time picker. Works as a plain date input without JavaScript;
 * booking.js turns it into a live availability calendar.
 * @var array $old @var array $errors @var array $slots @var string $minDate @var string $maxDate @var string $noticeBefore
 * Optional: $apiRef, $apiSig (rescheduling, so the customer's own day is not shown as booked)
 */
$dateErr = $errors['date'] ?? null;
$timeErr = $errors['time'] ?? null;
$selTime = old($old, 'time');
$days    = (int) site('booking.short_notice_days');
$waLink  = '<a href="' . e(whatsapp_url(t('Hi N One Creations, is a short notice booking possible?'))) . '" target="_blank" rel="noopener">';
$telLink = '<a href="tel:' . e(site('contact.phone_e164')) . '">' . e(site('contact.phone_display')) . '</a>';
?>
<div class="picker" data-picker data-min="<?= e($minDate) ?>" data-max="<?= e($maxDate) ?>" data-notice-before="<?= e($noticeBefore) ?>"
     <?php if (!empty($apiRef)): ?>data-ref="<?= e($apiRef) ?>" data-sig="<?= e($apiSig) ?>"<?php endif; ?>>
  <div class="picker-date">
    <label class="field" data-date-field>
      <span><?= e(t('Date')) ?></span>
      <input type="date" name="date" value="<?= e(old($old, 'date')) ?>" min="<?= e($minDate) ?>" max="<?= e($maxDate) ?>" required
             <?= $dateErr ? 'aria-invalid="true" aria-describedby="date-error"' : '' ?>>
      <small class="field-help"><?= e(t('We take one job per day. For dates less than {days} days away, please contact us to check we can make it.', ['days' => $days])) ?></small>
    </label>
    <div class="calendar" data-calendar hidden></div>
    <?php if ($dateErr): ?><p class="field-error" id="date-error"><?= e($dateErr) ?></p><?php endif; ?>
    <?php $sel = old($old, 'date'); $showNotice = $sel !== '' && $sel < $noticeBefore; ?>
    <div class="notice" data-notice role="status"<?= $showNotice ? '' : ' hidden' ?>>
      <strong><?= e(t('Short notice date.')) ?></strong>
      <?= t('This date is less than {days} days away, so please {wa}WhatsApp{/wa} or call us on {phone} to check we can make it. You can still send your booking request.', ['days' => $days, 'wa' => $waLink, '/wa' => '</a>', 'phone' => $telLink]) ?>
    </div>
  </div>

  <fieldset class="slots" data-slots>
    <legend><?= e(t('Preferred start time')) ?></legend>
    <p class="field-help"><?= e(t("A print takes about {hours} hours. We'll confirm the exact time with you.", ['hours' => job_hours()])) ?></p>
    <div class="slot-grid">
      <?php foreach ($slots as $slot): ?>
      <label class="slot">
        <input type="radio" name="time" value="<?= e($slot) ?>" <?= $selTime === $slot ? 'checked' : '' ?> required>
        <span><?= e(Availability::slotLabel($slot)) ?></span>
      </label>
      <?php endforeach; ?>
    </div>
    <?php if ($timeErr): ?><p class="field-error"><?= e($timeErr) ?></p><?php endif; ?>
  </fieldset>
</div>

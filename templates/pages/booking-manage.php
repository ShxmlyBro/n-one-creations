<?php
$messages = [
  'created'     => ['ok', $b['customer_email']
      ? t('Booking request sent! Your date is held for you. We will confirm it with you soon, and we have emailed you a copy.')
      : t('Booking request sent! Your date is held for you. We will confirm it with you soon.')],
  'cancelled'   => ['ok', t('Your booking has been cancelled.')],
  'rescheduled' => ['ok', t('Your booking has been moved to the new date. We will confirm it with you soon.')],
];
[$kind, $text] = $messages[(string) $flash] ?? (str_starts_with((string) $flash, 'error:') ? ['error', t(substr($flash, 6))] : [null, null]);
$status = $b['status'];
$tel = '<a href="tel:' . e(site('contact.phone_e164')) . '">' . e(site('contact.phone_display')) . '</a>';
?>
<section class="page-hero">
  <div class="container">
    <p class="eyebrow"><?= e(t('Booking {ref}', ['ref' => $b['ref']])) ?></p>
    <h1><?= e(t('Your booking')) ?></h1>
    <p class="lead"><?= e(t("Save this page. It's your private link to view, change or cancel your booking.")) ?></p>
  </div>
</section>
<section class="section section-tight">
  <div class="container narrow">
    <?php if ($text): ?><div class="alert alert-<?= $kind ?>" role="status"><?= e($text) ?></div><?php endif; ?>
    <div class="panel">
      <div class="panel-head">
        <h2><?= e(t('Booking details')) ?></h2>
        <span class="badge badge-<?= e($status) ?>"><?= e(t(Booking::STATUS_LABELS[$status])) ?></span>
      </div>
      <?php if ($status === 'pending' && !empty($b['short_notice'])): ?>
        <div class="notice"><strong><?= e(t('Short notice date.')) ?></strong> <?= t('Your date is less than {days} days away, so please {wa}WhatsApp{/wa} or call us on {phone} to check we can make it.', [
            'days' => (int) site('booking.short_notice_days'),
            'wa' => '<a href="' . e(whatsapp_url(t('Hi N One Creations, about my short notice booking {ref}:', ['ref' => $b['ref']]))) . '" target="_blank" rel="noopener">', '/wa' => '</a>',
            'phone' => $tel]) ?></div>
      <?php endif; ?>
      <?php if ($status === 'pending'): ?>
        <p class="muted"><?= e($b['customer_email'] ? t("We've reserved this date for you. We'll confirm by WhatsApp or phone, and by email.") : t("We've reserved this date for you. We'll confirm by WhatsApp or phone.")) ?></p>
      <?php elseif ($status === 'confirmed'): ?>
        <p class="muted"><?= e(t("You're all set. Our team will arrive at your location on this date.")) ?></p>
      <?php endif; ?>
      <?php if (!empty($b['owner_message']) && in_array($status, ['confirmed', 'declined', 'cancelled'], true)): ?>
        <p class="owner-note"><strong><?= e(t('Message from us:')) ?></strong> <?= nl2br(e($b['owner_message'])) ?></p>
      <?php endif; ?>
      <?php partial('booking-details', ['b' => $b]); ?>

      <?php if ($canChange): ?>
      <div class="panel-actions">
        <a class="btn btn-primary" href="<?= e($path) ?>/reschedule"><?= icon('calendar') ?><?= e(t('Change date or time')) ?></a>
        <details class="cancel-box">
          <summary class="btn btn-outline btn-danger"><?= e(t('Cancel booking')) ?></summary>
          <form method="post" action="<?= e($path) ?>/cancel">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <p><?= e(t('Are you sure? Your date will be released for other customers.')) ?></p>
            <button type="submit" class="btn btn-danger-solid"><?= e(t('Yes, cancel my booking')) ?></button>
          </form>
        </details>
      </div>
      <?php elseif (in_array($status, Booking::ACTIVE, true)): ?>
      <p class="small-note"><?= e(t('Your booking is less than {days} days away, so changes need to be made with us directly.', ['days' => (int) site('booking.cancel_cutoff_days') + 1])) ?></p>
      <?php endif; ?>
    </div>
    <p class="center contact-line"><?= t('Questions? {wa}WhatsApp us{/wa} or call {phone}.', [
        'wa' => '<a href="' . e(whatsapp_url(t('Hi N One Creations, about my booking {ref}:', ['ref' => $b['ref']]))) . '" target="_blank" rel="noopener">', '/wa' => '</a>', 'phone' => $tel]) ?></p>
  </div>
</section>

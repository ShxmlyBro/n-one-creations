<?php
[$kind, $text] = $flash ? explode(':', $flash, 2) : [null, null];
$status = $b['status'];
$waMsg = 'Hi ' . explode(' ', $b['customer_name'])[0] . ', this is N One Creations about your booking ' . $b['ref'] . ' on ' . date_label($b['booking_date'], 'j M') . '.';
?>
<section class="section section-tight owner">
  <div class="container narrow">
    <p class="owner-tag">Owner view &middot; private link</p>
    <h1 class="owner-h1">Booking <?= e($b['ref']) ?></h1>
    <?php if ($text): ?><div class="alert alert-<?= $kind === 'ok' ? 'ok' : 'error' ?>" role="status"><?= e($text) ?></div><?php endif; ?>
    <div class="panel">
      <div class="panel-head">
        <h2><?= e(date_label($b['booking_date'], 'D j M Y')) ?>, <?= e(time_label($b['start_time'])) ?></h2>
        <span class="badge-group">
          <?php if (!empty($b['short_notice'])): ?><span class="badge badge-notice">Short notice</span><?php endif; ?>
          <span class="badge badge-<?= e($status) ?>"><?= e(Booking::STATUS_LABELS[$status]) ?></span>
        </span>
      </div>
      <?php partial('booking-details', ['b' => $b]); ?>
      <p class="btn-row">
        <a class="btn btn-accent" href="https://wa.me/<?= e(ltrim($b['customer_phone'], '+')) ?>?text=<?= e(rawurlencode($waMsg)) ?>" target="_blank" rel="noopener"><?= icon('chat') ?>WhatsApp customer</a>
        <a class="btn btn-outline" href="tel:<?= e($b['customer_phone']) ?>"><?= icon('phone') ?>Call</a>
      </p>
    </div>

    <?php if (in_array($status, ['pending', 'confirmed'], true)): ?>
    <form class="panel" method="post">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <h2 class="panel-title">Your decision</h2>
      <label class="field">
        <span>Message to the customer <em class="opt">optional, included in their email</em></span>
        <textarea name="message" rows="2" maxlength="500" placeholder="e.g. Our team will arrive around 9 am."></textarea>
      </label>
      <div class="btn-row">
        <?php if ($status === 'pending'): ?>
          <button class="btn btn-primary" name="action" value="confirm">Confirm booking</button>
          <button class="btn btn-outline btn-danger" name="action" value="decline">Decline</button>
        <?php else: ?>
          <button class="btn btn-primary" name="action" value="complete">Mark as completed</button>
          <button class="btn btn-outline btn-danger" name="action" value="cancel">Cancel booking</button>
        <?php endif; ?>
      </div>
      <?php if (!$b['customer_email']): ?><p class="small-note">This customer didn't give an email address, so let them know on WhatsApp.</p><?php endif; ?>
    </form>
    <?php endif; ?>

    <div class="panel">
      <h2 class="panel-title">History</h2>
      <ul class="history">
        <?php foreach ($events as $ev): ?>
        <li><span><?= e(date('j M Y, g:i a', strtotime($ev['created_at']))) ?></span> <?= e(ucfirst($ev['event'])) ?> by <?= e($ev['actor']) ?><?= $ev['detail'] ? ': ' . e($ev['detail']) : '' ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
    <p><a href="<?= e(owner_upcoming_path()) ?>">&larr; All upcoming bookings</a></p>
  </div>
</section>

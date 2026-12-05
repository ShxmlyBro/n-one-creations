<?php /** @var array $b */ ?>
<dl class="details">
  <div><dt><?= e(t('Reference')) ?></dt><dd><strong><?= e($b['ref']) ?></strong></dd></div>
  <div><dt><?= e(t('Date')) ?></dt><dd><?= e(date_label($b['booking_date'])) ?></dd></div>
  <div><dt><?= e(t('Start time')) ?></dt><dd><?= e(time_label($b['start_time'])) ?> <span class="muted"><?= e(t('(about {hours} hours)', ['hours' => job_hours()])) ?></span></dd></div>
  <div><dt><?= e(t('Name')) ?></dt><dd><?= e($b['customer_name']) ?></dd></div>
  <div><dt><?= e(t('Phone')) ?></dt><dd><?= e(Booking::displayPhone($b['customer_phone'])) ?></dd></div>
  <?php if ($b['customer_email']): ?><div><dt><?= e(t('Email')) ?></dt><dd><?= e($b['customer_email']) ?></dd></div><?php endif; ?>
  <div><dt><?= e(t('Location')) ?></dt><dd><?= e($b['address']) ?>, <?= e(t($b['district'])) ?></dd></div>
  <div><dt><?= e(t('Wall area')) ?></dt><dd><?= $b['area_sqft'] !== null ? e(t('{area}, printing estimate {estimate} + transport', ['area' => sqft((float) $b['area_sqft']), 'estimate' => rupees((int) $b['estimate_lkr'])])) : e(t('Not given')) ?></dd></div>
  <?php if ($b['notes']): ?><div><dt><?= e(t('Notes')) ?></dt><dd><?= nl2br(e($b['notes'])) ?></dd></div><?php endif; ?>
  <?php if ($b['transport_lkr'] !== null && in_array($b['status'], ['confirmed', 'completed'], true)): ?>
  <div><dt><?= e(t('Transport')) ?></dt><dd><?= rupees((int) $b['transport_lkr']) ?></dd></div>
  <?php if (($total = Booking::total($b)) !== null): ?><div class="details-total"><dt><?= e(t('Estimated total')) ?></dt><dd><?= rupees($total) ?> <span class="muted"><?= e(t('(printing + transport)')) ?></span></dd></div><?php endif; ?>
  <?php endif; ?>
</dl>

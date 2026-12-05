<?php
$first = explode(' ', $b['customer_name'])[0];
$btn = 'display:inline-block;padding:12px 18px;border-radius:999px;text-decoration:none;font-weight:bold;background:#013B64;color:#ffffff;';
$intro = [
  'created'               => 'Thank you for your booking request. We have reserved this date for you and will confirm it shortly, usually by WhatsApp or phone.',
  'rescheduled'           => 'Your booking has been moved to the new date below. We will confirm it with you shortly.',
  'cancelled_by_customer' => 'Your booking has been cancelled as requested. We hope to work with you another time.',
  'confirmed'             => 'Good news: your booking is confirmed. We will see you on the date below.',
  'declined'              => 'Unfortunately we are not able to take this booking. Please get in touch and we will help you find another date.',
  'cancelled_by_owner'    => 'We are sorry, but we have had to cancel this booking. We will contact you to arrange another date.',
  'moved_by_owner'        => 'As agreed with you, your booking has been moved to the date and time below.',
][$event];
?>
<h1 style="margin:0 0 8px;font-size:20px;color:#013B64;">Hi <?= e($first) ?>,</h1>
<p style="margin:0;"><?= e($intro) ?></p>
<?php if (!empty($b['owner_message']) && in_array($event, ['confirmed', 'declined', 'cancelled_by_owner'], true)): ?>
<p style="margin:12px 0 0;padding:12px;background:#FEF1E7;border-radius:8px;"><strong>Message from us:</strong><br><?= nl2br(e($b['owner_message'])) ?></p>
<?php endif; ?>
<?php if (!empty($b['short_notice']) && in_array($event, ['created', 'rescheduled'], true)): ?>
<p style="margin:12px 0 0;padding:12px;background:#FEF0C7;border-radius:8px;"><strong>Short notice date:</strong> your date is less than <?= (int) site('booking.short_notice_days') ?> days away, so please WhatsApp or call us on <?= e(site('contact.phone_display')) ?> to check we can make it.</p>
<?php endif; ?>
<?php require __DIR__ . '/_details.php'; ?>
<?php if (in_array($event, ['created', 'rescheduled', 'confirmed', 'moved_by_owner'], true)): ?>
<p>Need to change or cancel? Use your private booking link:</p>
<p><a href="<?= e($manageUrl) ?>" style="<?= $btn ?>">View or change my booking</a></p>
<?php endif; ?>
<p>Questions? WhatsApp or call us on <?= e(site('contact.phone_display')) ?>.</p>

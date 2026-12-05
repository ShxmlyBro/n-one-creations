<?php $btn = 'display:inline-block;padding:12px 18px;border-radius:999px;text-decoration:none;font-weight:bold;margin:4px 6px 4px 0;'; ?>
<h1 style="margin:0 0 8px;font-size:20px;color:#013B64;"><?= e($title) ?></h1>
<p style="margin:0;">
<?php if ($event === 'created'): ?>A customer has asked to book this date. It is held for them until you confirm or decline it.
<?php elseif ($event === 'rescheduled'): ?>The customer moved their booking to a new date. Please confirm the new date.
<?php else: ?>The customer cancelled this booking. The date is free again.<?php endif; ?>
</p>
<?php if (!empty($b['short_notice'])): ?>
<p style="margin:12px 0 0;padding:12px;background:#FEF0C7;border-radius:8px;"><strong>Short notice:</strong> this date is less than <?= (int) site('booking.short_notice_days') ?> days away. The customer has been asked to contact you.</p>
<?php endif; ?>
<?php require __DIR__ . '/_details.php'; ?>
<?php if ($event !== 'cancelled_by_customer'): ?>
<p><a href="<?= e($ownerUrl) ?>" style="<?= $btn ?>background:#013B64;color:#ffffff;">Open in admin panel</a>
<a href="<?= e($waUrl) ?>" style="<?= $btn ?>background:#F58634;color:#012C4B;">WhatsApp the customer</a></p>
<?php endif; ?>
<p style="font-size:13px;"><a href="<?= e($listUrl) ?>" style="color:#0A4C7C;">Go to the admin dashboard</a> (you will be asked to log in).</p>

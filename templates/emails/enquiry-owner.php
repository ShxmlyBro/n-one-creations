<?php $btn = 'display:inline-block;padding:12px 18px;border-radius:999px;text-decoration:none;font-weight:bold;margin:4px 6px 4px 0;'; ?>
<h1 style="margin:0 0 8px;font-size:20px;color:#013B64;">New message from the website</h1>
<p style="margin:0;"><?= e($q['name']) ?> would like you to reply by <strong><?= e($pref) ?></strong>.</p>
<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;margin:16px 0;font-size:14px;">
<?php foreach ([
  'Reference' => $q['ref'],
  'Topic'     => $topic,
  'Name'      => $q['name'],
  'Phone'     => $q['phone'] ? Booking::displayPhone($q['phone']) : '-',
  'Email'     => $q['email'] ?: '-',
  'District'  => $q['district'] ?: '-',
  'Received'  => date('D j M Y, g:i a', strtotime($q['created_at'])),
] as $label => $value): ?>
<tr><td style="padding:7px 0;border-bottom:1px solid #E2E8EE;color:#56636E;width:30%;"><?= e($label) ?></td><td style="padding:7px 0;border-bottom:1px solid #E2E8EE;font-weight:bold;"><?= e((string) $value) ?></td></tr>
<?php endforeach; ?>
</table>
<p style="margin:0 0 6px;color:#56636E;font-size:13px;">Message</p>
<p style="margin:0 0 16px;padding:12px;background:#F5F8FB;border-radius:8px;"><?= nl2br(e($q['message'])) ?></p>
<p>
<?php if ($waUrl): ?><a href="<?= e($waUrl) ?>" style="<?= $btn ?>background:#F58634;color:#012C4B;">Reply on WhatsApp</a><?php endif; ?>
<?php if ($q['email']): ?><a href="mailto:<?= e($q['email']) ?>?subject=<?= e(rawurlencode('Re: your message to N One Creations (' . $q['ref'] . ')')) ?>" style="<?= $btn ?>background:#013B64;color:#ffffff;">Reply by email</a><?php endif; ?>
</p>
<?php if ($q['email']): ?><p style="font-size:12px;color:#56636E;">You can also just press Reply on this email.</p><?php endif; ?>

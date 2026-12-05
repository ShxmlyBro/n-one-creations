<h1 style="margin:0 0 8px;font-size:20px;color:#013B64;">Hi <?= e(explode(' ', $q['name'])[0]) ?>,</h1>
<p style="margin:0 0 12px;">Thank you for contacting <?= e(site('name')) ?>. We have received your message and will get back to you by <strong><?= e($pref) ?></strong> as soon as we can.</p>
<p style="margin:0 0 6px;color:#56636E;font-size:13px;">Your message (reference <?= e($q['ref']) ?>)</p>
<p style="margin:0 0 16px;padding:12px;background:#F5F8FB;border-radius:8px;"><?= nl2br(e($q['message'])) ?></p>
<p>Need a faster answer? WhatsApp or call us on <?= e(site('contact.phone_display')) ?>.</p>

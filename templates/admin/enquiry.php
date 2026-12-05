<?php
$first = explode(' ', $q['name'])[0];
$wa = $q['phone'] ? 'https://wa.me/' . ltrim($q['phone'], '+') . '?text=' . rawurlencode("Hi $first, thank you for contacting N One Creations.") : null;
?>
<p class="back-link"><a href="/admin/enquiries">&larr; All messages</a></p>
<div class="admin-cols">
  <div class="panel">
    <div class="panel-head">
      <h2><?= e(Enquiry::TOPICS[$q['topic']] ?? $q['topic']) ?></h2>
      <span class="badge badge-msg-<?= e($q['status']) ?>"><?= e(Enquiry::STATUSES[$q['status']]) ?></span>
    </div>
    <blockquote class="msg-body"><?= nl2br(e($q['message'])) ?></blockquote>
    <dl class="details">
      <div><dt>From</dt><dd><?= e($q['name']) ?></dd></div>
      <div><dt>Phone</dt><dd><?= $q['phone'] ? '<a href="tel:' . e($q['phone']) . '">' . e(Booking::displayPhone($q['phone'])) . '</a>' : '<span class="muted">Not given</span>' ?></dd></div>
      <div><dt>Email</dt><dd><?= $q['email'] ? '<a href="mailto:' . e($q['email']) . '">' . e($q['email']) . '</a>' : '<span class="muted">Not given</span>' ?></dd></div>
      <div><dt>Wants a reply by</dt><dd><strong><?= e(Enquiry::PREFERRED[$q['preferred']]) ?></strong></dd></div>
      <div><dt>District</dt><dd><?= e($q['district'] ?: '-') ?></dd></div>
      <div><dt>Received</dt><dd><?= e(date('D j M Y, g:i a', strtotime($q['created_at']))) ?> <span class="muted">&middot; <?= e($q['ref']) ?></span></dd></div>
    </dl>
    <div class="btn-row">
      <?php if ($wa): ?><a class="btn btn-accent btn-sm" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= icon('chat') ?>Reply on WhatsApp</a><a class="btn btn-outline btn-sm" href="tel:<?= e($q['phone']) ?>"><?= icon('phone') ?>Call</a><?php endif; ?>
      <?php if ($q['email']): ?><a class="btn btn-outline btn-sm" href="mailto:<?= e($q['email']) ?>?subject=<?= e(rawurlencode('Re: your message to N One Creations (' . $q['ref'] . ')')) ?>"><?= icon('mail') ?>Reply by email</a><?php endif; ?>
    </div>
  </div>
  <form class="panel" method="post">
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <h2 class="panel-title">Status</h2>
    <div class="choices">
      <?php foreach (Enquiry::STATUSES as $k => $label): ?>
      <label class="choice"><input type="radio" name="status" value="<?= $k ?>" <?= $q['status'] === $k ? 'checked' : '' ?>><span><?= e($label) ?></span></label>
      <?php endforeach; ?>
    </div>
    <label class="field"><span>Private notes</span><textarea name="admin_notes" rows="4" maxlength="2000"><?= e((string) $q['admin_notes']) ?></textarea></label>
    <div class="btn-row"><button class="btn btn-primary" type="submit">Save</button></div>
  </form>
</div>
<div class="panel">
  <h2 class="panel-title">Delete personal data</h2>
  <details class="danger-box">
    <summary class="btn btn-outline btn-danger">Delete this message permanently</summary>
    <form method="post">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <p>The message and the sender's details will be removed. This cannot be undone.</p>
      <button class="btn btn-danger-solid" name="action" value="delete">Yes, delete permanently</button>
    </form>
  </details>
</div>

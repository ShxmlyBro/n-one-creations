<?php
$status = $b['status'];
$first = explode(' ', $b['customer_name'])[0];
$manageUrl = base_url($managePath);
$total = Booking::total($b);
// Ready-made WhatsApp messages (for customers without email, or a personal touch)
$lines = ["Hi $first, this is N One Creations about your booking {$b['ref']}.", '',
    'Date: ' . date_label($b['booking_date'], 'l, j F Y'), 'Start time: ' . time_label($b['start_time']),
    'Location: ' . $b['address'] . ', ' . $b['district']];
if ($b['estimate_lkr'] !== null) { $lines[] = 'Printing estimate: ' . rupees((int) $b['estimate_lkr']); }
if ($b['transport_lkr'] !== null) { $lines[] = 'Transport: ' . rupees((int) $b['transport_lkr']); }
if ($total !== null) { $lines[] = 'Estimated total: ' . rupees($total); }
$waConfirm = "https://wa.me/" . ltrim($b['customer_phone'], '+') . '?text=' . rawurlencode(implode("\n", array_merge(
    [$status === 'confirmed' ? 'Your booking is confirmed.' : 'About your booking request:'], $lines, ['', 'View or change your booking: ' . $manageUrl])));
$waHello = "https://wa.me/" . ltrim($b['customer_phone'], '+') . '?text=' . rawurlencode("Hi $first, this is N One Creations about your booking request for " . date_label($b['booking_date'], 'j M') . '.');
?>
<p class="back-link"><a href="/admin/bookings">&larr; All bookings</a></p>
<div class="admin-cols">
  <div>
    <div class="panel">
      <div class="panel-head">
        <h2><?= e(date_label($b['booking_date'], 'D j M Y')) ?>, <?= e(time_label($b['start_time'])) ?></h2>
        <span class="badge-group">
          <?php if ($b['short_notice'] && in_array($status, Booking::ACTIVE, true)): ?><span class="badge badge-notice">Short notice</span><?php endif; ?>
          <span class="badge badge-<?= e($status) ?>"><?= e(Booking::STATUS_LABELS[$status]) ?></span>
        </span>
      </div>
      <dl class="details">
        <div><dt>Reference</dt><dd><strong><?= e($b['ref']) ?></strong> <span class="muted">&middot; <?= $b['source'] === 'admin' ? 'added by admin' : 'booked on website' ?> <?= e(date('j M Y, g:i a', strtotime($b['created_at']))) ?></span></dd></div>
        <div><dt>Name</dt><dd><?= e($b['customer_name']) ?></dd></div>
        <div><dt>Phone</dt><dd><a href="tel:<?= e($b['customer_phone']) ?>"><?= e(Booking::displayPhone($b['customer_phone'])) ?></a></dd></div>
        <div><dt>Email</dt><dd><?= $b['customer_email'] ? '<a href="mailto:' . e($b['customer_email']) . '">' . e($b['customer_email']) . '</a>' : '<span class="muted">Not given</span>' ?></dd></div>
        <div><dt>Location</dt><dd><?= e($b['address']) ?>, <?= e($b['district']) ?></dd></div>
        <div><dt>Wall area</dt><dd><?= $b['area_sqft'] !== null ? e(Quote::fmt((float) $b['area_sqft'])) . ' sq ft' : '<span class="muted">Not given</span>' ?></dd></div>
        <div><dt>Printing estimate</dt><dd><?= $b['estimate_lkr'] !== null ? rupees((int) $b['estimate_lkr']) : '<span class="muted">Needs wall size</span>' ?></dd></div>
        <div><dt>Transport</dt><dd><?= $b['transport_lkr'] !== null ? rupees((int) $b['transport_lkr']) : '<span class="muted">Not set yet</span>' ?></dd></div>
        <?php if ($total !== null): ?><div class="details-total"><dt>Estimated total</dt><dd><?= rupees($total) ?></dd></div><?php endif; ?>
        <?php if ($b['notes']): ?><div><dt>Customer notes</dt><dd><?= nl2br(e($b['notes'])) ?></dd></div><?php endif; ?>
        <?php if ($b['owner_message']): ?><div><dt>Last message to customer</dt><dd><?= nl2br(e($b['owner_message'])) ?></dd></div><?php endif; ?>
      </dl>
      <div class="btn-row">
        <a class="btn btn-accent btn-sm" href="<?= e($waHello) ?>" target="_blank" rel="noopener"><?= icon('chat') ?>WhatsApp customer</a>
        <?php if (in_array($status, Booking::ACTIVE, true)): ?>
        <a class="btn btn-outline btn-sm" href="<?= e($waConfirm) ?>" target="_blank" rel="noopener"><?= icon('chat') ?>Send booking details on WhatsApp</a>
        <?php endif; ?>
        <a class="btn btn-outline btn-sm" href="tel:<?= e($b['customer_phone']) ?>"><?= icon('phone') ?>Call</a>
      </div>
      <p class="small-note">Customer's private booking link: <a href="<?= e($managePath) ?>" target="_blank" rel="noopener">open</a></p>
    </div>

    <div class="panel">
      <h2 class="panel-title">History</h2>
      <ul class="history">
        <?php foreach ($events as $ev): ?>
        <li><span><?= e(date('j M Y, g:i a', strtotime($ev['created_at']))) ?></span> <?= e(['transport' => 'Transport updated', 'moved' => 'Moved', 'rescheduled' => 'Rescheduled', 'pending' => 'Re-opened'][$ev['event']] ?? ucfirst($ev['event'])) ?> by <?= e($ev['admin_name'] ?? $ev['actor']) ?><?= $ev['detail'] ? ': ' . e($ev['detail']) : '' ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  </div>

  <div>
    <form class="panel" method="post">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <h2 class="panel-title">Price and decision</h2>
      <label class="field">
        <span>Transport cost (Rs.)</span>
        <input type="text" name="transport" inputmode="numeric" value="<?= $b['transport_lkr'] !== null ? (int) $b['transport_lkr'] : '' ?>" placeholder="e.g. 3500">
        <small class="field-help">Agree this with the customer first. It is shown to them only once the booking is confirmed.</small>
      </label>
      <label class="field">
        <span>Private notes <em class="opt">only admins see these</em></span>
        <textarea name="admin_notes" rows="3" maxlength="2000"><?= e((string) $b['admin_notes']) ?></textarea>
      </label>
      <?php if ($status !== 'completed'): ?>
      <label class="field">
        <span>Message to the customer <em class="opt">optional, included in their email</em></span>
        <textarea name="message" rows="2" maxlength="500" placeholder="e.g. Our team will arrive around 9 am."></textarea>
      </label>
      <?php endif; ?>
      <div class="btn-row">
        <button class="btn btn-outline" name="action" value="save">Save</button>
        <?php if ($status === 'pending'): ?>
          <button class="btn btn-primary" name="action" value="confirm">Save and confirm</button>
          <button class="btn btn-outline btn-danger" name="action" value="decline">Decline</button>
        <?php elseif ($status === 'confirmed'): ?>
          <button class="btn btn-primary" name="action" value="complete">Mark as completed</button>
          <button class="btn btn-outline btn-danger" name="action" value="cancel">Cancel booking</button>
        <?php elseif (in_array($status, ['declined', 'cancelled'], true)): ?>
          <button class="btn btn-primary" name="action" value="reopen">Re-open as waiting</button>
        <?php endif; ?>
      </div>
      <?php if (in_array($status, Booking::ACTIVE, true)): ?>
      <p class="small-note"><?= $b['customer_email'] ? 'Confirming, declining or cancelling emails the customer.' : 'This customer has no email, so use "Send booking details on WhatsApp" after you decide.' ?></p>
      <?php endif; ?>
    </form>

    <?php if ($status === 'confirmed' && $b['customer_email']): ?>
    <form class="panel" method="post">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <h2 class="panel-title">Confirmation email</h2>
      <p class="muted">Changed the transport cost after confirming? Send the confirmation again so the customer sees the latest amounts.</p>
      <button class="btn btn-outline" name="action" value="resend"><?= icon('mail') ?>Re-send confirmation</button>
    </form>
    <?php endif; ?>

    <?php if (!in_array($status, Booking::ACTIVE, true)): ?>
    <div class="panel">
      <h2 class="panel-title">Delete personal data</h2>
      <p class="muted">Use this when a customer asks you to delete their information, or to clear out old records (see the <a href="/privacy" target="_blank" rel="noopener">privacy notice</a>). This cannot be undone.</p>
      <details class="danger-box">
        <summary class="btn btn-outline btn-danger">Delete this booking permanently</summary>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <p>All details for <?= e($b['ref']) ?> (<?= e($b['customer_name']) ?>) and its history will be removed.</p>
          <button class="btn btn-danger-solid" name="action" value="delete">Yes, delete permanently</button>
        </form>
      </details>
    </div>
    <?php endif; ?>

    <?php if (in_array($status, Booking::ACTIVE, true)): ?>
    <form class="panel" method="post">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="action" value="move">
      <h2 class="panel-title">Move to another date</h2>
      <div class="form-grid">
        <label class="field">
          <span>New date</span>
          <input type="date" name="date" value="<?= e($b['booking_date']) ?>" required>
        </label>
        <label class="field">
          <span>Start time</span>
          <select name="time">
            <?php foreach ($slots as $s): ?><option value="<?= e($s) ?>" <?= $s . ':00' === $b['start_time'] ? 'selected' : '' ?>><?= e(Availability::slotLabel($s)) ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
      <label class="check"><input type="checkbox" name="notify" value="1" <?= $b['customer_email'] ? 'checked' : 'disabled' ?>> Email the customer about the new date</label>
      <p class="small-note">Admins can use any day (including blocked days) that has no other booking.</p>
      <button class="btn btn-outline" type="submit"><?= icon('calendar') ?>Move booking</button>
    </form>
    <?php endif; ?>
  </div>
</div>

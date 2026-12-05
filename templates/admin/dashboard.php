<?php
$confirmedSoon = array_filter($next, fn ($b) => $b['status'] === 'confirmed');
$nextJob = $confirmedSoon ? reset($confirmedSoon) : null;
?>
<div class="stat-grid">
  <a class="stat<?= $pendingCount ? ' is-alert' : '' ?>" href="/admin/bookings?view=pending"><span class="stat-num"><?= (int) $pendingCount ?></span><span class="stat-label">Bookings waiting for you</span></a>
  <a class="stat" href="/admin/bookings"><span class="stat-num"><?= count($confirmedSoon) ?></span><span class="stat-label">Confirmed jobs, next 14 days</span></a>
  <a class="stat<?= $newEnquiries ? ' is-alert' : '' ?>" href="/admin/enquiries"><span class="stat-num"><?= (int) $newEnquiries ?></span><span class="stat-label">New messages</span></a>
  <div class="stat"><span class="stat-num stat-sm"><?= $nextJob ? e(date_label($nextJob['booking_date'], 'D j M')) : '-' ?></span><span class="stat-label">Next confirmed job<?= $nextJob ? ': ' . e($nextJob['district']) : '' ?></span></div>
</div>

<section class="admin-section">
  <div class="section-bar">
    <h2>Needs your decision</h2>
    <a class="btn btn-outline btn-sm" href="/admin/bookings/new"><?= icon('plus') ?>Add a booking</a>
  </div>
  <?php $rows = $pending; $empty = 'Nothing waiting. New booking requests will appear here.'; require __DIR__ . '/_booking-table.php'; ?>
</section>

<section class="admin-section">
  <div class="section-bar"><h2>Next 14 days</h2><a href="/admin/calendar">Open calendar &rarr;</a></div>
  <?php $rows = $next; $empty = 'No bookings in the next 14 days.'; require __DIR__ . '/_booking-table.php'; ?>
</section>

<section class="admin-section">
  <div class="section-bar"><h2>New messages</h2><a href="/admin/enquiries">All messages &rarr;</a></div>
  <?php if (!$enquiries): ?>
    <p class="muted empty">No new messages.</p>
  <?php else: ?>
  <ul class="msg-list">
    <?php foreach ($enquiries as $q): ?>
    <li><a href="/admin/enquiries/<?= (int) $q['id'] ?>"><strong><?= e($q['name']) ?></strong> <span class="muted">&middot; <?= e(Enquiry::TOPICS[$q['topic']] ?? $q['topic']) ?> &middot; <?= e(date('j M, g:i a', strtotime($q['created_at']))) ?></span><br><span class="msg-preview"><?= e(mb_strimwidth($q['message'], 0, 140, '...')) ?></span></a></li>
    <?php endforeach; ?>
  </ul>
  <?php endif; ?>
</section>

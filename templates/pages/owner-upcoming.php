<section class="section section-tight owner">
  <div class="container">
    <p class="owner-tag">Owner view &middot; private link</p>
    <h1 class="owner-h1">Upcoming bookings</h1>
    <?php if (!$bookings): ?>
      <div class="panel"><p class="muted">No upcoming bookings yet.</p></div>
    <?php else: ?>
    <div class="table-wrap">
      <table class="data-table">
        <thead><tr><th scope="col">Date</th><th scope="col">Time</th><th scope="col">Customer</th><th scope="col">District</th><th scope="col">Area</th><th scope="col">Status</th><th scope="col"><span class="visually-hidden">Open</span></th></tr></thead>
        <tbody>
        <?php foreach ($bookings as $b): ?>
          <tr>
            <td><?= e(date_label($b['booking_date'], 'D j M Y')) ?></td>
            <td><?= e(time_label($b['start_time'])) ?></td>
            <td><?= e($b['customer_name']) ?><br><small><?= e(Booking::displayPhone($b['customer_phone'])) ?></small></td>
            <td><?= e($b['district']) ?></td>
            <td><?= $b['area_sqft'] !== null ? e(Quote::fmt((float) $b['area_sqft'])) . ' sq ft' : '-' ?></td>
            <td><span class="badge badge-<?= e($b['status']) ?>"><?= e(Booking::STATUS_LABELS[$b['status']]) ?></span><?php if (!empty($b['short_notice'])): ?> <span class="badge badge-notice">Short notice</span><?php endif; ?></td>
            <td><a href="<?= e(owner_booking_path($b['ref'])) ?>">Open <?= e($b['ref']) ?></a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
    <p class="small-note">To block a holiday or day off (until the admin panel is ready), run <code>php bin/block-date.php 2026-12-25 "Holiday"</code>.</p>
  </div>
</section>

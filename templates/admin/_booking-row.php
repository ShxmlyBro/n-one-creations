<?php /** @var array $b */ ?>
<tr>
  <td><a href="/admin/bookings/<?= (int) $b['id'] ?>"><strong><?= e(date_label($b['booking_date'], 'D j M')) ?></strong></a><br><small><?= e(time_label($b['start_time'])) ?></small></td>
  <td><?= e($b['customer_name']) ?><br><small><?= e(Booking::displayPhone($b['customer_phone'])) ?></small></td>
  <td><?= e($b['district']) ?></td>
  <td>
    <span class="badge badge-<?= e($b['status']) ?>"><?= e(Booking::STATUS_LABELS[$b['status']]) ?></span>
    <?php if ($b['short_notice'] && in_array($b['status'], Booking::ACTIVE, true)): ?><span class="badge badge-notice">Short notice</span><?php endif; ?>
  </td>
  <td class="num"><?= $b['estimate_lkr'] !== null ? rupees((int) $b['estimate_lkr']) : '-' ?><?php if ($b['transport_lkr'] !== null): ?><br><small>+ <?= rupees((int) $b['transport_lkr']) ?> transport</small><?php endif; ?></td>
  <td><a href="/admin/bookings/<?= (int) $b['id'] ?>" aria-label="Open booking <?= e($b['ref']) ?>"><?= e($b['ref']) ?></a></td>
</tr>

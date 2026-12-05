<?php
/** @var DateTimeImmutable $first */
$prev = $first->modify('-1 month')->format('Y-m');
$next = $first->modify('+1 month')->format('Y-m');
$today = Availability::today()->format('Y-m-d');
$lead = (int) $first->format('w');
$days = (int) $first->format('t');
?>
<div class="admin-cols cols-wide">
  <div class="panel cal-panel">
    <div class="section-bar">
      <a class="icon-btn" href="/admin/calendar?month=<?= $prev ?>" aria-label="Previous month">&#8249;</a>
      <h2 class="cal-month"><?= e($first->format('F Y')) ?></h2>
      <a class="icon-btn" href="/admin/calendar?month=<?= $next ?>" aria-label="Next month">&#8250;</a>
    </div>
    <div class="acal" role="grid" aria-label="<?= e($first->format('F Y')) ?>">
      <?php foreach (['Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'] as $d): ?><div class="acal-dow" role="columnheader"><?= $d ?></div><?php endforeach; ?>
      <?php for ($i = 0; $i < $lead; $i++): ?><div class="acal-pad"></div><?php endfor; ?>
      <?php for ($d = 1; $d <= $days; $d++):
          $date = $first->format('Y-m-') . sprintf('%02d', $d);
          $w = (int) (new DateTimeImmutable($date))->format('w');
          $classes = ['acal-day'];
          if ($date === $today) $classes[] = 'is-today';
          if ($date < $today) $classes[] = 'is-past';
          if (isset($blocked[$date])) $classes[] = 'is-blocked';
          if (!in_array($w, $openDays, true)) $classes[] = 'is-closed';
      ?>
      <div class="<?= implode(' ', $classes) ?>" role="gridcell">
        <span class="acal-num"><?= $d ?></span>
        <?php foreach ($byDay[$date] ?? [] as $b): ?>
          <a class="acal-chip chip-<?= e($b['status']) ?>" href="/admin/bookings/<?= (int) $b['id'] ?>" title="<?= e($b['customer_name'] . ', ' . $b['district']) ?>">
            <?= e(date('g a', strtotime($b['start_time']))) ?> <?= e(explode(' ', $b['customer_name'])[0]) ?>
          </a>
        <?php endforeach; ?>
        <?php if (isset($blocked[$date])): ?><span class="acal-block"><?= e($blocked[$date] ?: 'Blocked') ?></span><?php endif; ?>
        <?php if (empty($byDay[$date]) && $date >= $today && !isset($blocked[$date])): ?><a class="acal-add" href="/admin/bookings/new?date=<?= $date ?>" aria-label="Add booking on <?= e(date_label($date, 'j F')) ?>">+</a><?php endif; ?>
      </div>
      <?php endfor; ?>
    </div>
    <p class="cal-key"><span class="key chip-pending">Waiting</span><span class="key chip-confirmed">Confirmed</span><span class="key chip-completed">Completed</span><span class="key key-blocked">Blocked</span></p>
  </div>

  <div>
    <form class="panel" method="post" action="/admin/calendar/block">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <h2 class="panel-title">Block days</h2>
      <p class="muted">Holidays, leave or any day you can't take work. Customers will see these days as unavailable.</p>
      <div class="form-grid">
        <label class="field"><span>From</span><input type="date" name="from" required min="<?= e($today) ?>"></label>
        <label class="field"><span>To <em class="opt">optional</em></span><input type="date" name="to" min="<?= e($today) ?>"></label>
        <label class="field field-wide"><span>Reason <em class="opt">only admins see this</em></span><input type="text" name="reason" maxlength="120" placeholder="e.g. Poya day, family event"></label>
      </div>
      <button class="btn btn-primary" type="submit">Block</button>
    </form>

    <div class="panel">
      <h2 class="panel-title">Blocked days coming up</h2>
      <?php if (!$upcomingBlocked): ?>
        <p class="muted">None.</p>
      <?php else: ?>
      <ul class="blocked-list">
        <?php foreach ($upcomingBlocked as $day => $reason): ?>
        <li>
          <span><strong><?= e(date_label($day, 'D j M Y')) ?></strong><?= $reason ? '<br><small class="muted">' . e($reason) . '</small>' : '' ?></span>
          <form method="post" action="/admin/calendar/unblock">
            <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
            <input type="hidden" name="day" value="<?= e($day) ?>">
            <button class="btn btn-outline btn-sm" type="submit" aria-label="Unblock <?= e(date_label($day, 'j F Y')) ?>">Unblock</button>
          </form>
        </li>
        <?php endforeach; ?>
      </ul>
      <?php endif; ?>
    </div>
  </div>
</div>

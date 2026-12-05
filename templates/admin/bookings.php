<?php $tabs = ['upcoming' => 'Upcoming', 'pending' => 'Waiting (' . (int) $pendingCount . ')', 'past' => 'Past', 'all' => 'All']; ?>
<div class="section-bar">
  <nav class="tabs" aria-label="Filter bookings">
    <?php foreach ($tabs as $k => $label): ?>
      <a href="/admin/bookings?view=<?= $k ?><?= $q !== '' ? '&amp;q=' . e(rawurlencode($q)) : '' ?>"<?= $tab === $k ? ' aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
  </nav>
  <a class="btn btn-primary btn-sm" href="/admin/bookings/new"><?= icon('plus') ?>Add a booking</a>
</div>
<form class="search-bar" method="get" role="search">
  <input type="hidden" name="view" value="<?= e($tab) ?>">
  <label class="visually-hidden" for="q">Search bookings</label>
  <input id="q" type="search" name="q" value="<?= e($q) ?>" placeholder="Search by name, phone, email or reference">
  <button class="btn btn-outline btn-sm" type="submit">Search</button>
  <?php if ($q !== ''): ?><a href="/admin/bookings?view=<?= e($tab) ?>">Clear</a><?php endif; ?>
</form>
<?php $rows = $bookings; $empty = $q !== '' ? 'No bookings match your search.' : 'No bookings here yet.'; require __DIR__ . '/_booking-table.php'; ?>

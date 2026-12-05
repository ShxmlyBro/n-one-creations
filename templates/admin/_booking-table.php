<?php /** @var array $rows @var string $empty */ ?>
<?php if (!$rows): ?>
  <p class="muted empty"><?= e($empty) ?></p>
<?php else: ?>
<div class="table-wrap">
  <table class="data-table">
    <thead><tr><th scope="col">Date</th><th scope="col">Customer</th><th scope="col">District</th><th scope="col">Status</th><th scope="col" class="num">Estimate</th><th scope="col">Ref</th></tr></thead>
    <tbody><?php foreach ($rows as $b) { require __DIR__ . '/_booking-row.php'; } ?></tbody>
  </table>
</div>
<?php endif; ?>

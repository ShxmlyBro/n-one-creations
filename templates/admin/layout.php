<?php
/** @var string $content @var array $user */
$path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/admin', PHP_URL_PATH);
$nav = [
    ['/admin', 'grid', 'Dashboard', null, fn ($p) => $p === '/admin'],
    ['/admin/bookings', 'list', 'Bookings', $pendingCount ?: null, fn ($p) => str_starts_with($p, '/admin/bookings')],
    ['/admin/calendar', 'calendar', 'Calendar', null, fn ($p) => str_starts_with($p, '/admin/calendar')],
    ['/admin/enquiries', 'chat', 'Messages', $newEnquiries ?: null, fn ($p) => str_starts_with($p, '/admin/enquiries')],
    ['/admin/settings', 'cog', 'Settings', null, fn ($p) => str_starts_with($p, '/admin/settings')],
    ['/admin/admins', 'users', 'Admins', null, fn ($p) => str_starts_with($p, '/admin/admins')],
];
?><!doctype html>
<html lang="en-LK"<?= current_theme() ? ' data-theme="' . current_theme() . '"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="color-scheme" content="light dark">
<title><?= e($title) ?> | <?= e(site('name')) ?> admin</title>
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
<link rel="stylesheet" href="<?= asset('css/main.css') ?>">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<script src="<?= asset('js/theme.js') ?>" defer></script>
</head>
<body class="admin">
<?php partial('icons'); ?>
<a class="skip-link" href="#admin-main">Skip to content</a>
<div class="admin-shell">
  <aside class="admin-side">
    <a class="brand admin-brand" href="/admin">
      <img src="<?= asset('img/logo-mark-96.webp') ?>" width="34" height="38" alt="">
      <span class="brand-text"><span>N ONE</span><small>ADMIN</small></span>
    </a>
    <nav class="admin-nav" aria-label="Admin">
      <?php foreach ($nav as [$href, $ic, $label, $count, $isActive]): ?>
        <a href="<?= $href ?>"<?= $isActive($path) ? ' aria-current="page"' : '' ?>>
          <?= icon($ic) ?><span><?= e($label) ?></span>
          <?php if ($count): ?><b class="nav-count" aria-label="<?= (int) $count ?> waiting"><?= (int) $count ?></b><?php endif; ?>
        </a>
      <?php endforeach; ?>
    </nav>
  </aside>
  <div class="admin-main">
    <header class="admin-top">
      <h1 class="admin-title"><?= e($title) ?></h1>
      <div class="admin-tools">
        <?= theme_toggle() ?>
        <a class="btn btn-outline btn-sm" href="/" target="_blank" rel="noopener"><?= icon('external') ?><span class="hide-sm">View website</span></a>
        <a class="admin-user" href="/admin/account" title="My account"><?= icon('user') ?><span class="hide-sm"><?= e($user['name']) ?></span></a>
        <form method="post" action="/admin/logout">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <button class="icon-btn" type="submit" aria-label="Log out" title="Log out"><?= icon('out') ?></button>
        </form>
      </div>
    </header>
    <main id="admin-main" class="admin-content">
      <?php if (!empty($flashText)): ?><div class="alert alert-<?= $flashKind === 'ok' ? 'ok' : 'error' ?>" role="status"><?= e($flashText) ?></div><?php endif; ?>
      <?= $content ?>
    </main>
  </div>
</div>
</body>
</html>

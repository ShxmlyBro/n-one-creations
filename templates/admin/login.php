<!doctype html>
<html lang="en-LK"<?= current_theme() ? ' data-theme="' . current_theme() . '"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="color-scheme" content="light dark">
<title>Admin login | <?= e(site('name')) ?></title>
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
<link rel="stylesheet" href="<?= asset('css/main.css') ?>">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
<script src="<?= asset('js/theme.js') ?>" defer></script>
</head>
<body class="admin admin-login-page">
<?php partial('icons'); ?>
<main class="login-wrap">
  <form class="panel login-card" method="post" novalidate>
    <div class="login-head">
      <img src="<?= asset('img/logo-mark-192.webp') ?>" width="52" height="60" alt="">
      <div><h1>Admin login</h1><p class="muted"><?= e(site('name')) ?></p></div>
      <?= theme_toggle() ?>
    </div>
    <?php if ($error): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
    <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
    <label class="field">
      <span>Email</span>
      <input type="email" name="email" value="<?= e($email) ?>" autocomplete="username" required autofocus>
    </label>
    <label class="field">
      <span>Password</span>
      <input type="password" name="password" autocomplete="current-password" required>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Log in</button>
    <p class="small-note center"><a href="/">&larr; Back to the website</a></p>
  </form>
</main>
</body>
</html>

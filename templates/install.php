<?php
[$fk, $ft] = $flash ? explode(':', $flash, 2) : [null, null];
$err = fn (string $k) => isset($errors[$k]) ? '<p class="field-error">' . e($errors[$k]) . '</p>' : '';
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex, nofollow">
<meta name="color-scheme" content="light dark">
<title>Website setup | <?= e(site('name')) ?></title>
<link rel="stylesheet" href="<?= asset('css/main.css') ?>">
<link rel="stylesheet" href="<?= asset('css/admin.css') ?>">
</head>
<body class="admin admin-login-page">
<main class="login-wrap">
  <div class="install-card">
    <div class="login-head">
      <img src="<?= asset('img/logo-mark-192.webp') ?>" width="52" height="60" alt="">
      <div><h1>Website setup</h1><p class="muted"><?= e(site('name')) ?></p></div>
    </div>
    <?php if ($ft): ?><div class="alert alert-<?= $fk === 'ok' ? 'ok' : 'error' ?>" role="status"><?= e($ft) ?></div><?php endif; ?>

    <?php if (!$unlocked): ?>
    <form class="panel" method="post">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="step" value="unlock">
      <p class="muted">Enter the INSTALL_TOKEN from the .env file on the server.</p>
      <label class="field"><span>Setup token</span><input type="password" name="token" autocomplete="off" required autofocus></label>
      <button class="btn btn-primary btn-block" type="submit">Continue</button>
    </form>
    <?php else: ?>

    <section class="panel">
      <h2 class="panel-title">1. Server check</h2>
      <ul class="checks">
        <?php foreach ($checks as [$label, $ok, $help]): ?>
        <li class="<?= $ok ? 'ok' : 'bad' ?>"><span aria-hidden="true"><?= $ok ? '&#10003;' : '!' ?></span> <?= e($label) ?><?php if (!$ok && $help): ?><br><small><?= e($help) ?></small><?php endif; ?></li>
        <?php endforeach; ?>
      </ul>
    </section>

    <?php if ($dbOk): ?>
    <section class="panel">
      <h2 class="panel-title">2. Database</h2>
      <?php if ($pending): ?>
        <p>These updates need to be applied: <strong><?= e(implode(', ', $pending)) ?></strong></p>
        <form method="post">
          <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
          <input type="hidden" name="step" value="migrate">
          <button class="btn btn-primary" type="submit">Set up the database</button>
        </form>
      <?php else: ?>
        <p class="ok-line">&#10003; The database is up to date.</p>
      <?php endif; ?>
    </section>

    <?php if (!$pending): ?>
    <section class="panel">
      <h2 class="panel-title">3. First admin</h2>
      <?php if ($admins > 0): ?>
        <p class="ok-line">&#10003; An admin account exists. <a href="/admin">Go to the admin panel</a>.</p>
        <div class="notice"><strong>Last step:</strong> delete the INSTALL_TOKEN line from the .env file on the server. This page will then disappear. (Leave it in only while you are installing an update.)</div>
      <?php else: ?>
      <form method="post" novalidate>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="step" value="admin">
        <label class="field"><span>Your name</span><input type="text" name="name" value="<?= e($old['name'] ?? '') ?>" maxlength="80" required><?= $err('name') ?></label>
        <label class="field"><span>Email (used to log in)</span><input type="email" name="email" value="<?= e($old['email'] ?? '') ?>" maxlength="160" required><?= $err('email') ?></label>
        <label class="field"><span>Password (at least 10 characters)</span><input type="password" name="password" autocomplete="new-password" required><?= $err('password') ?></label>
        <label class="field"><span>Repeat password</span><input type="password" name="password_confirm" autocomplete="new-password" required><?= $err('password_confirm') ?></label>
        <button class="btn btn-primary" type="submit">Create admin account</button>
      </form>
      <?php endif; ?>
    </section>
    <?php endif; ?>
    <?php endif; ?>
    <?php endif; ?>
  </div>
</main>
</body>
</html>

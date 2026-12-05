<?php $home = !empty($isHome) ? '' : '/'; ?>
<header class="site-header">
  <div class="container header-inner">
    <a class="brand" href="/">
      <img src="<?= asset('img/logo-mark-96.webp') ?>" srcset="<?= asset('img/logo-mark-96.webp') ?> 1x, <?= asset('img/logo-mark-192.webp') ?> 2x" width="42" height="48" alt="">
      <span class="brand-text"><span>N ONE</span><small>CREATIONS</small></span>
    </a>
    <div class="header-tools">
      <?= lang_toggle() ?>
      <?= theme_toggle() ?>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
      <?= icon('menu') ?><span class="visually-hidden"><?= e(t('Menu')) ?></span>
    </button>
    </div>
    <nav id="site-nav" class="site-nav" aria-label="<?= e(t('Main')) ?>">
      <ul>
        <li><a href="<?= $home ?>#services"><?= e(t('Services')) ?></a></li>
        <li><a href="<?= $home ?>#process"><?= e(t('How it works')) ?></a></li>
        <li><a href="<?= $home ?>#pricing"><?= e(t('Pricing')) ?></a></li>
        <li><a href="/quote"><?= e(t('Instant quote')) ?></a></li>
        <li><a href="/contact"><?= e(t('Contact')) ?></a></li>
      </ul>
      <a class="btn btn-accent btn-sm" href="/book"><?= icon('calendar') ?><?= e(t('Book a date')) ?></a>
    </nav>
  </div>
</header>

<?php $c = site('contact'); $home = !empty($isHome) ? '' : '/'; ?>
<footer class="site-footer">
  <div class="container footer-grid">
    <div class="footer-brand">
      <a class="brand brand-light" href="/">
        <img src="<?= asset('img/logo-mark-96.webp') ?>" srcset="<?= asset('img/logo-mark-96.webp') ?> 1x, <?= asset('img/logo-mark-192.webp') ?> 2x" width="42" height="48" alt="" loading="lazy">
        <span class="brand-text"><span>N ONE</span><small>CREATIONS</small></span>
      </a>
      <p><?= e(t('{tagline}. Based in {city}, serving customers all over the island.', ['tagline' => site_text('tagline'), 'city' => t($c['city'])])) ?></p>
    </div>
    <div>
      <h2 class="footer-title"><?= e(t('Explore')) ?></h2>
      <ul class="footer-links">
        <li><a href="<?= $home ?>#services"><?= e(t('Services')) ?></a></li>
        <li><a href="<?= $home ?>#process"><?= e(t('How it works')) ?></a></li>
        <li><a href="<?= $home ?>#pricing"><?= e(t('Pricing')) ?></a></li>
        <li><a href="/quote"><?= e(t('Instant quote')) ?></a></li>
        <li><a href="/book"><?= e(t('Book a date')) ?></a></li>
        <li><a href="/contact"><?= e(t('Contact us')) ?></a></li>
      </ul>
    </div>
    <div>
      <h2 class="footer-title"><?= e(t('Contact')) ?></h2>
      <ul class="footer-links">
        <li><a href="tel:<?= e($c['phone_e164']) ?>"><?= icon('phone') ?><?= e($c['phone_display']) ?></a></li>
        <li><a href="<?= e(whatsapp_url()) ?>" rel="noopener" target="_blank"><?= icon('chat') ?>WhatsApp</a></li>
        <li><a href="mailto:<?= e($c['email']) ?>"><?= icon('mail') ?><?= e($c['email']) ?></a></li>
        <li><a href="<?= e($c['instagram']) ?>" rel="noopener" target="_blank"><?= icon('insta') ?><?= e($c['instagram_handle']) ?></a></li>
        <li><a href="<?= e($c['facebook']) ?>" rel="noopener" target="_blank"><?= icon('facebook') ?>Facebook</a></li>
      </ul>
    </div>
  </div>
  <div class="container footer-bottom">
    <p>&copy; <?= date('Y') ?> <?= e(site('name')) ?>. <?= e(t('All rights reserved.')) ?> <a href="/privacy"><?= e(t('Privacy')) ?></a></p>
    <a href="#main"><?= e(t('Back to top')) ?></a>
  </div>
</footer>

<?php $c = site('contact'); ?>
<nav class="mobile-bar" aria-label="<?= e(t('Quick contact')) ?>">
  <a href="tel:<?= e($c['phone_e164']) ?>"><?= icon('phone') ?><span><?= e(t('Call')) ?></span></a>
  <a href="<?= e(whatsapp_url(t('Hi N One Creations, I would like to know more about wall printing.'))) ?>" rel="noopener" target="_blank"><?= icon('chat') ?><span>WhatsApp</span></a>
  <a href="/book" class="is-accent"><?= icon('calendar') ?><span><?= e(t('Book')) ?></span></a>
</nav>

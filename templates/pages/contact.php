<?php
$c   = site('contact');
$b   = site('booking');
$inv = fn (string $k) => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="c-' . $k . '-error"' : '';
$msg = fn (string $k) => isset($errors[$k]) ? '<p class="field-error" id="c-' . $k . '-error">' . e($errors[$k]) . '</p>' : '';
$req = '<em class="req">' . e(t('required')) . '</em>';
$opt = '<em class="opt">' . e(t('optional')) . '</em>';
?>
<section class="page-hero">
  <div class="container">
    <nav class="breadcrumbs" aria-label="<?= e(t('Breadcrumb')) ?>"><a href="/"><?= e(t('Home')) ?></a><span aria-hidden="true">/</span><span aria-current="page"><?= e(t('Contact')) ?></span></nav>
    <h1><?= e(t('Contact us')) ?></h1>
    <p class="lead"><?= e(t('Questions about a wall, a design or pricing? Send us a message, or reach us directly on WhatsApp for the fastest reply.')) ?></p>
  </div>
</section>

<section class="section section-tight">
  <div class="container contact-layout">
    <div id="message">
      <?php if ($sent): ?>
      <div class="panel sent-panel" role="status">
        <span class="sent-icon"><?= icon('shield') ?></span>
        <h2><?= e(t('Thank you, your message has been sent')) ?></h2>
        <p class="muted"><?= e(t("We'll get back to you as soon as we can, usually on the same day. If you gave an email address, we've sent you a copy.")) ?></p>
        <div class="btn-row">
          <a class="btn btn-primary" href="/book"><?= icon('calendar') ?><?= e(t('Book a date')) ?></a>
          <a class="btn btn-outline" href="/contact"><?= e(t('Send another message')) ?></a>
        </div>
      </div>
      <?php else: ?>
      <form class="panel contact-form" method="post" action="/contact#message" novalidate>
        <h2 class="panel-title"><?= e(t('Send us a message')) ?></h2>
        <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
        <input type="hidden" name="ts" value="<?= e($ts) ?>">
        <div class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
        <?php if ($formError): ?><div class="alert alert-error" role="alert"><?= e($formError) ?></div><?php endif; ?>

        <div class="form-grid">
          <label class="field">
            <span><?= e(t('Your name')) ?> <?= $req ?></span>
            <input type="text" name="name" value="<?= e(old($old, 'name')) ?>" autocomplete="name" maxlength="80" required<?= $inv('name') ?>>
            <?= $msg('name') ?>
          </label>
          <label class="field">
            <span><?= e(t('What is it about?')) ?> <?= $req ?></span>
            <select name="topic" required<?= $inv('topic') ?>>
              <option value=""><?= e(t('Choose a topic')) ?></option>
              <?php foreach (Enquiry::TOPICS as $k => $label): ?>
              <option value="<?= e($k) ?>" <?= old($old, 'topic') === $k ? 'selected' : '' ?>><?= e(t($label)) ?></option>
              <?php endforeach; ?>
            </select>
            <?= $msg('topic') ?>
          </label>
          <label class="field">
            <span><?= e(t('Phone / WhatsApp')) ?></span>
            <input type="tel" name="phone" value="<?= e(old($old, 'phone')) ?>" autocomplete="tel" inputmode="tel" placeholder="077 123 4567" maxlength="20"<?= $inv('phone') ?>>
            <?= $msg('phone') ?>
          </label>
          <label class="field">
            <span><?= e(t('Email')) ?></span>
            <input type="email" name="email" value="<?= e(old($old, 'email')) ?>" autocomplete="email" maxlength="160"<?= $inv('email') ?>>
            <?= $msg('email') ?>
          </label>
          <fieldset class="field-wide choice-group">
            <legend><?= e(t('How should we reply?')) ?></legend>
            <div class="choices">
              <?php foreach (Enquiry::PREFERRED as $k => $label): ?>
              <label class="choice"><input type="radio" name="preferred" value="<?= e($k) ?>" <?= old($old, 'preferred') === $k ? 'checked' : '' ?>><span><?= e(t($label)) ?></span></label>
              <?php endforeach; ?>
            </div>
          </fieldset>
          <label class="field">
            <span><?= e(t('District')) ?> <?= $opt ?></span>
            <select name="district">
              <option value=""><?= e(t('Choose your district')) ?></option>
              <?php foreach (site('districts') as $d): ?>
              <option value="<?= e($d) ?>" <?= old($old, 'district') === $d ? 'selected' : '' ?>><?= e(t($d)) ?></option>
              <?php endforeach; ?>
            </select>
            <small class="field-help"><?= e(t('Helps us work out transport.')) ?></small>
          </label>
          <label class="field field-wide">
            <span><?= e(t('Message')) ?> <?= $req ?></span>
            <textarea name="message" rows="5" maxlength="2000" required placeholder="<?= e(t('Tell us about your wall: size, indoor or outdoor, and the design you have in mind.')) ?>"<?= $inv('message') ?>><?= e(old($old, 'message')) ?></textarea>
            <?= $msg('message') ?>
          </label>
        </div>
        <p class="small-note"><?= t('We only use your details to reply to your message (see our {link}privacy notice{/link}).', ['link' => '<a href="/privacy">', '/link' => '</a>']) ?></p>
        <div class="btn-row">
          <button type="submit" class="btn btn-accent btn-lg"><?= icon('mail') ?><?= e(t('Send message')) ?></button>
        </div>
      </form>
      <?php endif; ?>
    </div>

    <aside class="contact-aside" aria-label="<?= e(t('Other ways to contact us')) ?>">
      <a class="contact-card is-primary" href="<?= e(whatsapp_url(t('Hi N One Creations, I have a question about wall printing.'))) ?>" target="_blank" rel="noopener">
        <span class="contact-icon"><?= icon('chat') ?></span>
        <span class="contact-label"><?= e(t('WhatsApp (fastest)')) ?></span><span class="contact-value"><?= e($c['phone_display']) ?></span>
      </a>
      <a class="contact-card" href="tel:<?= e($c['phone_e164']) ?>">
        <span class="contact-icon"><?= icon('phone') ?></span>
        <span class="contact-label"><?= e(t('Call')) ?></span><span class="contact-value"><?= e($c['phone_display']) ?></span>
      </a>
      <a class="contact-card" href="mailto:<?= e($c['email']) ?>">
        <span class="contact-icon"><?= icon('mail') ?></span>
        <span class="contact-label"><?= e(t('Email')) ?></span><span class="contact-value"><?= e($c['email']) ?></span>
      </a>
      <a class="contact-card" href="<?= e($c['instagram']) ?>" target="_blank" rel="noopener">
        <span class="contact-icon"><?= icon('insta') ?></span>
        <span class="contact-label">Instagram</span><span class="contact-value"><?= e($c['instagram_handle']) ?></span>
      </a>
      <a class="contact-card" href="<?= e($c['facebook']) ?>" target="_blank" rel="noopener">
        <span class="contact-icon"><?= icon('facebook') ?></span>
        <span class="contact-label">Facebook</span><span class="contact-value"><?= e($c['facebook_handle']) ?></span>
      </a>
      <div class="contact-card is-static">
        <span class="contact-icon"><?= icon('pin') ?></span>
        <span class="contact-label"><?= e(t('Based in')) ?></span><span class="contact-value"><?= e(t('{city}, {country}. We travel all island.', ['city' => t($c['city']), 'country' => t($c['country'])])) ?></span>
      </div>
      <div class="contact-card is-static">
        <span class="contact-icon"><?= icon('clock') ?></span>
        <span class="contact-label"><?= e(t('Working hours')) ?></span><span class="contact-value"><?= e(t('Every day, {start} to {end}', ['start' => hour_label($b['day_start'], true), 'end' => hour_label($b['day_end'], true)])) ?></span>
      </div>
    </aside>
  </div>
</section>

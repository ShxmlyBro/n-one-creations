<?php
$rate = (int) site('pricing.rate_per_sqft');
$err  = fn (string $k) => $errors[$k] ?? null;
$inv  = fn (string $k) => isset($errors[$k]) ? ' aria-invalid="true" aria-describedby="' . $k . '-error"' : '';
$msg  = fn (string $k) => isset($errors[$k]) ? '<p class="field-error" id="' . $k . '-error">' . e($errors[$k]) . '</p>' : '';
$req  = '<em class="req">' . e(t('required')) . '</em>';
$opt  = '<em class="opt">' . e(t('optional')) . '</em>';
?>
<section class="page-hero">
  <div class="container">
    <nav class="breadcrumbs" aria-label="<?= e(t('Breadcrumb')) ?>"><a href="/"><?= e(t('Home')) ?></a><span aria-hidden="true">/</span><span aria-current="page"><?= e(t('Book a date')) ?></span></nav>
    <h1><?= e(t('Book a date')) ?></h1>
    <p class="lead"><?= e(t("Pick a day and start time, tell us where the wall is, and we'll confirm your booking.")) ?></p>
  </div>
</section>

<section class="section section-tight">
  <div class="container book-layout">
    <form class="book-form" method="post" action="/book" novalidate data-book-form data-rate="<?= $rate ?>">
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="ts" value="<?= e($ts) ?>">
      <div class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>

      <ol class="stepper" data-stepper hidden>
        <li data-stepper-item="1" aria-current="step"><span>1</span><?= e(t('Date & time')) ?></li>
        <li data-stepper-item="2"><span>2</span><?= e(t('Your details')) ?></li>
        <li data-stepper-item="3"><span>3</span><?= e(t('Review')) ?></li>
      </ol>

      <?php if ($formError): ?>
      <div class="alert alert-error" role="alert" tabindex="-1" data-form-alert><?= e($formError) ?></div>
      <?php endif; ?>

      <fieldset class="step" data-step="1">
        <legend class="step-title"><?= e(t('1. Choose a date and start time')) ?></legend>
        <?php partial('date-time-picker', compact('old', 'errors', 'slots', 'minDate', 'maxDate', 'noticeBefore')); ?>
        <div class="step-nav" data-js-only hidden>
          <button type="button" class="btn btn-primary" data-next><?= e(t('Continue')) ?> <?= icon('arrow') ?></button>
        </div>
      </fieldset>

      <fieldset class="step" data-step="2">
        <legend class="step-title"><?= e(t('2. Your details')) ?></legend>
        <div class="form-grid">
          <label class="field">
            <span><?= e(t('Full name')) ?> <?= $req ?></span>
            <input type="text" name="name" value="<?= e(old($old, 'name')) ?>" autocomplete="name" maxlength="80" required<?= $inv('name') ?>>
            <?= $msg('name') ?>
          </label>
          <label class="field">
            <span><?= e(t('Phone / WhatsApp')) ?> <?= $req ?></span>
            <input type="tel" name="phone" value="<?= e(old($old, 'phone')) ?>" autocomplete="tel" inputmode="tel" placeholder="077 123 4567" maxlength="20" required<?= $inv('phone') ?>>
            <?= $msg('phone') ?>
          </label>
          <label class="field">
            <span><?= e(t('Email')) ?> <?= $opt ?></span>
            <input type="email" name="email" value="<?= e(old($old, 'email')) ?>" autocomplete="email" maxlength="160"<?= $inv('email') ?>>
            <small class="field-help"><?= e(t('Add it to get your confirmation by email.')) ?></small>
            <?= $msg('email') ?>
          </label>
          <label class="field">
            <span><?= e(t('District')) ?> <?= $req ?></span>
            <select name="district" required<?= $inv('district') ?>>
              <option value=""><?= e(t('Choose your district')) ?></option>
              <?php foreach (site('districts') as $d): ?>
              <option value="<?= e($d) ?>" <?= old($old, 'district') === $d ? 'selected' : '' ?>><?= e(t($d)) ?></option>
              <?php endforeach; ?>
            </select>
            <?= $msg('district') ?>
          </label>
          <label class="field field-wide">
            <span><?= e(t('Address of the wall')) ?> <?= $req ?></span>
            <textarea name="address" rows="2" maxlength="300" autocomplete="street-address" required<?= $inv('address') ?>><?= e(old($old, 'address')) ?></textarea>
            <?= $msg('address') ?>
          </label>
          <label class="field">
            <span><?= e(t('Approx. wall area (sq ft)')) ?> <?= $opt ?></span>
            <input type="text" name="area" value="<?= e(old($old, 'area')) ?>" inputmode="decimal" placeholder="<?= e(t('e.g. {n}', ['n' => 80])) ?>" maxlength="9" pattern="\d{1,5}(\.\d{1,2})?"<?= $inv('area') ?>>
            <small class="field-help"><?= t('Not sure? {link}Use the calculator{/link} or leave it empty.', ['link' => '<a href="/quote">', '/link' => '</a>']) ?></small>
            <?= $msg('area') ?>
          </label>
          <label class="field field-wide">
            <span><?= e(t('Anything else we should know?')) ?> <?= $opt ?></span>
            <textarea name="notes" rows="3" maxlength="1000" placeholder="<?= e(t('Design ideas, wall type, indoor or outdoor, parking or access details...')) ?>"><?= e(old($old, 'notes')) ?></textarea>
          </label>
        </div>
        <div class="step-nav" data-js-only hidden>
          <button type="button" class="btn btn-outline" data-back><?= e(t('Back')) ?></button>
          <button type="button" class="btn btn-primary" data-next><?= e(t('Review booking')) ?> <?= icon('arrow') ?></button>
        </div>
      </fieldset>

      <fieldset class="step" data-step="3">
        <legend class="step-title"><?= e(t('3. Review and send')) ?></legend>
        <dl class="review" data-review hidden></dl>
        <p class="small-note"><?= t("This is a booking request. Your date is held for you, and we'll confirm it by WhatsApp, phone or email. We only use your details to arrange this booking (see our {link}privacy notice{/link}).", ['link' => '<a href="/privacy">', '/link' => '</a>']) ?></p>
        <div class="step-nav">
          <button type="button" class="btn btn-outline" data-back data-js-only hidden><?= e(t('Back')) ?></button>
          <button type="submit" class="btn btn-accent btn-lg" data-submit><?= icon('calendar') ?><?= e(t('Send booking request')) ?></button>
        </div>
      </fieldset>
    </form>

    <aside class="book-aside" aria-label="<?= e(t('Booking summary')) ?>">
      <div class="summary-card">
        <h2 class="summary-title"><?= e(t('Your booking')) ?></h2>
        <dl class="summary-list">
          <div><dt><?= e(t('Service')) ?></dt><dd><?= e(t('Wall printing, on site')) ?></dd></div>
          <div><dt><?= e(t('Date')) ?></dt><dd data-sum-date><?= e(t('Not chosen yet')) ?></dd></div>
          <div><dt><?= e(t('Start time')) ?></dt><dd data-sum-time><?= e(t('Not chosen yet')) ?></dd></div>
          <div><dt><?= e(t('Estimate')) ?></dt><dd data-sum-estimate><?= e(t('{rate} per sq ft', ['rate' => rupees($rate)])) ?></dd></div>
        </dl>
        <p class="summary-note"><?= e(site_text('pricing.transport_note')) ?></p>
        <ul class="summary-points">
          <li><?= icon('calendar') ?><?= e(t('Book {days}+ days ahead for the best choice of dates', ['days' => (int) site('booking.short_notice_days')])) ?></li>
          <li><?= icon('truck') ?><?= e(t('We come to you, anywhere in Sri Lanka')) ?></li>
          <li><?= icon('clock') ?><?= e(t('A print takes about {hours} hours', ['hours' => job_hours()])) ?></li>
        </ul>
        <p class="summary-help"><?= t('Prefer to talk? {wa}WhatsApp us{/wa} or call {phone}.', [
            'wa' => '<a href="' . e(whatsapp_url(t('Hi N One Creations, I would like to book a date for wall printing.'))) . '" target="_blank" rel="noopener">', '/wa' => '</a>',
            'phone' => '<a href="tel:' . e(site('contact.phone_e164')) . '">' . e(site('contact.phone_display')) . '</a>']) ?></p>
      </div>
    </aside>
  </div>
</section>
<script src="<?= asset('js/booking.js') ?>" defer></script>

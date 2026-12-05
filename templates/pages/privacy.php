<?php
$c = site('contact'); $p = site('privacy');
$name  = e(site('name'));
$email = '<a href="mailto:' . e($c['email']) . '">' . e($c['email']) . '</a>';
$phone = e($c['phone_display']);
$li = fn (string $bold, string $text, array $vars = []) => '<li><strong>' . e(t($bold)) . '</strong> ' . e(t($text, $vars)) . '</li>';
?>
<section class="page-hero">
  <div class="container">
    <nav class="breadcrumbs" aria-label="<?= e(t('Breadcrumb')) ?>"><a href="/"><?= e(t('Home')) ?></a><span aria-hidden="true">/</span><span aria-current="page"><?= e(t('Privacy')) ?></span></nav>
    <h1><?= e(t('Privacy notice')) ?></h1>
    <p class="lead"><?= e(t('How {name} collects, uses and protects your personal information.', ['name' => site('name')])) ?></p>
  </div>
</section>
<section class="section section-tight">
  <div class="container narrow prose">
    <p class="muted"><?= e(t('Last updated: {date}', ['date' => date_label($p['updated'], 'j F Y')])) ?></p>
    <?php if (lang() === 'si'): ?>
    <p class="notice"><?= e(t('This is a translation for your convenience. If the Sinhala and English versions differ, the English version applies.')) ?> <a href="/lang?set=en&amp;back=%2Fprivacy" lang="en">Read in English</a></p>
    <?php endif; ?>

    <h2><?= e(t('Who we are')) ?></h2>
    <p><?= t('{name} is a wall printing business based in {city}, Sri Lanka. We are responsible for the personal information you give us through this website. You can contact us about privacy at {email} or on {phone}.', ['name' => $name, 'city' => e(t($c['city'])), 'email' => $email, 'phone' => $phone]) ?></p>
    <p><?= e(t("This notice is written with Sri Lanka's Personal Data Protection Act, No. 9 of 2022 in mind.")) ?></p>

    <h2><?= e(t('What we collect')) ?></h2>
    <ul>
      <?= $li('When you book a date:', 'your name, phone number, email address (if you give one), district, the address of the wall, the wall size and any notes, plus the date and time you choose.') ?>
      <?= $li('When you send us a message:', 'your name, phone number and/or email address, how you would like us to reply, your district (if you give it) and your message.') ?>
      <?= $li('Security information:', 'to stop spam and abuse we keep a scrambled code made from your internet address. We cannot turn it back into your actual address. Short-term records used to limit repeated form submissions are deleted automatically within an hour.') ?>
    </ul>
    <p><?= e(t('We do not use advertising or tracking tools, and we do not sell your information.')) ?></p>

    <h2><?= e(t('Why we use it')) ?></h2>
    <ul>
      <li><?= e(t('To arrange, confirm and carry out your booking, including travelling to your location and agreeing the price and transport cost with you.')) ?></li>
      <li><?= e(t('To reply to your messages and questions.')) ?></li>
      <li><?= e(t('To send you emails about your booking, such as confirmations and changes.')) ?></li>
      <li><?= e(t('To keep the website secure and prevent spam.')) ?></li>
    </ul>

    <h2><?= e(t('Who can see it')) ?></h2>
    <ul>
      <li><?= e(t('The {name} team members who manage bookings.', ['name' => site('name')])) ?></li>
      <li><?= e(t('Our website hosting provider, which stores the website and its database.')) ?></li>
      <li><?= e(t('Google (Gmail), which we use to send booking and message emails.')) ?></li>
      <li><?= e(t("If you choose to contact us on WhatsApp, WhatsApp's own privacy terms apply to that conversation.")) ?></li>
    </ul>
    <p><?= e(t('We only share your information with others if the law requires it.')) ?></p>

    <h2><?= e(t('Cookies')) ?></h2>
    <p><?= e(t('We use only three small cookies, and none of them tracks you:')) ?></p>
    <ul>
      <li><strong>noc_session</strong> <?= e(t('keeps forms secure while you fill them in (and keeps team members logged in). It is deleted when you close your browser.')) ?></li>
      <li><strong>theme</strong> <?= e(t('remembers whether you chose light or dark mode. It is only set if you use the light/dark button.')) ?></li>
      <li><strong>lang</strong> <?= e(t('remembers that you chose to read the website in Sinhala. It is only set if you use the language button.')) ?></li>
    </ul>

    <h2><?= e(t('How long we keep it')) ?></h2>
    <ul>
      <li><?= e(t('Booking records: up to {years} years after the booking date, for our records and accounts. Then we delete them.', ['years' => (int) $p['booking_years']])) ?></li>
      <li><?= e(t('Messages sent through the contact form: up to {months} months.', ['months' => (int) $p['enquiry_months']])) ?></li>
    </ul>

    <h2><?= e(t('Your rights')) ?></h2>
    <p><?= e(t('You can ask us to:')) ?></p>
    <ul>
      <li><?= e(t('give you a copy of the information we hold about you,')) ?></li>
      <li><?= e(t('correct anything that is wrong,')) ?></li>
      <li><?= e(t('delete your information (unless we must keep it, for example for an active booking), or')) ?></li>
      <li><?= e(t('stop using it for a particular purpose.')) ?></li>
    </ul>
    <p><?= t('To do any of these, email {email} or WhatsApp us on {phone}. We may ask you to confirm who you are first. If you are not happy with how we handle your information, you can contact the Data Protection Authority of Sri Lanka.', ['email' => $email, 'phone' => $phone]) ?></p>

    <h2><?= e(t('Keeping it safe')) ?></h2>
    <p><?= e(t('The website uses an encrypted connection (HTTPS). Team members log in with individual accounts and strong passwords, and only they can see booking details. Your booking page is protected by a private link that only you receive.')) ?></p>

    <h2><?= e(t('Changes to this notice')) ?></h2>
    <p><?= e(t('If we change how we use your information, we will update this page and the date at the top.')) ?></p>
  </div>
</section>

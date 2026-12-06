<?php
$c    = site('contact');
$p    = site('pricing');
$b    = site('booking');
$rate = (int) $p['rate_per_sqft'];
$examples = [[8, 6], [10, 8], [12, 10]];
?>
<section class="hero">
  <div class="container hero-grid">
    <div class="hero-copy">
      <p class="eyebrow"><?= e(site_text('content.hero_eyebrow')) ?></p>
      <h1><?= highlight(site_text('content.hero_title')) ?></h1>
      <p class="lead"><?= e(site_text('description')) ?></p>
      <div class="hero-ctas">
        <a class="btn btn-accent btn-lg" href="/book"><?= icon('calendar') ?><?= e(t('Book a date')) ?></a>
        <a class="btn btn-ghost-light btn-lg" href="#process"><?= e(t('How it works')) ?></a>
      </div>
      <ul class="hero-facts">
        <li><?= icon('truck') ?><span><?= e(t('We come to you, anywhere in Sri Lanka')) ?></span></li>
        <li><?= icon('clock') ?><span><?= e(t('A typical print takes {hours} hours', ['hours' => job_hours()])) ?></span></li>
        <li><?= icon('calc') ?><span><?= e(t('Clear pricing: {rate} per sq ft', ['rate' => rupees($rate)])) ?></span></li>
      </ul>
    </div>
    <div class="hero-card">
      <?php partial('quote-card', ['quote' => $quote, 'walls' => $walls]); ?>
    </div>
  </div>
</section>

<section class="section" id="services" aria-labelledby="services-title">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow eyebrow-dark"><?= e(t('What we do')) ?></p>
      <h2 id="services-title"><?= e(site_text('content.services_title')) ?></h2>
      <p><?= e(site_text('content.services_intro')) ?></p>
    </div>
    <div class="cards-3">
      <article class="feature-card">
        <span class="feature-icon"><?= icon('spark') ?></span>
        <h3><?= e(site_text('content.feature1_title')) ?></h3>
        <p><?= e(site_text('content.feature1_text')) ?></p>
      </article>
      <article class="feature-card">
        <span class="feature-icon"><?= icon('brush') ?></span>
        <h3><?= e(site_text('content.feature2_title')) ?></h3>
        <p><?= e(site_text('content.feature2_text')) ?></p>
      </article>
      <article class="feature-card">
        <span class="feature-icon"><?= icon('shield') ?></span>
        <h3><?= e(site_text('content.feature3_title')) ?></h3>
        <p><?= e(site_text('content.feature3_text')) ?></p>
      </article>
    </div>
  </div>
</section>

<section class="section section-tint" id="process" aria-labelledby="process-title">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow eyebrow-dark"><?= e(t('How it works')) ?></p>
      <h2 id="process-title"><?= e(t('From plain wall to printed wall in four steps')) ?></h2>
    </div>
    <ol class="steps">
      <li class="step">
        <span class="step-no">1</span>
        <h3><?= e(t('Get an instant quote')) ?></h3>
        <p><?= e(t('Enter your wall size in the calculator and see the estimated cost straight away.')) ?></p>
      </li>
      <li class="step">
        <span class="step-no">2</span>
        <h3><?= e(t('Choose your date')) ?></h3>
        <p><?= t('Pick a free day in our {link}booking calendar{/link}. We take one job per day, so your date is yours. Need it within {days} days? Just call us first.', ['link' => '<a href="/book">', '/link' => '</a>', 'days' => (int) $b['short_notice_days']]) ?></p>
      </li>
      <li class="step">
        <span class="step-no">3</span>
        <h3><?= e(t('We come to you')) ?></h3>
        <p><?= e(t('Our team travels to your home, shop or office, wherever you are in Sri Lanka.')) ?></p>
      </li>
      <li class="step">
        <span class="step-no">4</span>
        <h3><?= e(t('Your wall is printed')) ?></h3>
        <p><?= e(t('A typical print takes {hours} hours, between {start} and {end}.', ['hours' => job_hours(), 'start' => hour_label($b['day_start']), 'end' => hour_label($b['day_end'])])) ?></p>
      </li>
    </ol>
  </div>
</section>

<section class="section" id="pricing" aria-labelledby="pricing-title">
  <div class="container pricing-grid">
    <div class="pricing-copy">
      <p class="eyebrow eyebrow-dark"><?= e(t('Pricing')) ?></p>
      <h2 id="pricing-title"><?= e(t('Simple pricing, based on wall size')) ?></h2>
      <p><?= e(t('You pay for the area we print. Multiply the width by the height of your wall in feet, and that is your square footage.')) ?> <?= e(site_text('pricing.transport_note')) ?></p>
      <div class="price-big"><strong><?= rupees($rate) ?></strong><span><?= e(t('per square foot')) ?></span></div>
      <div class="btn-row">
        <a class="btn btn-primary" href="#calculator"><?= icon('calc') ?><?= e(t('Calculate your wall')) ?></a>
        <a class="btn btn-outline" href="/quote#wall-preview"><?= icon('brush') ?><?= e(t('Preview a design')) ?></a>
      </div>
    </div>
    <div class="price-examples">
      <h3 class="table-title"><?= e(t('Example walls')) ?></h3>
      <table>
        <thead><tr><th scope="col"><?= e(t('Wall size')) ?></th><th scope="col"><?= e(t('Area')) ?></th><th scope="col"><?= e(t('Estimate')) ?></th></tr></thead>
        <tbody>
        <?php foreach ($examples as [$w, $h]): ?>
          <tr><td><?= e(t('{w} ft × {h} ft', ['w' => $w, 'h' => $h])) ?></td><td><?= e(sqft($w * $h)) ?></td><td><?= rupees($w * $h * $rate) ?></td></tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <p class="small-note"><?= e(site_text('pricing.estimate_note')) ?></p>
    </div>
  </div>
</section>

<section class="cta-band" aria-labelledby="cta-title">
  <div class="container cta-inner">
    <div>
      <h2 id="cta-title"><?= e(t('Ready to print your wall?')) ?></h2>
      <p><?= e(t('Available any day from {start} to {end}. Booking {days} or more days ahead gives you the best choice of dates.', ['start' => hour_label($b['day_start'], true), 'end' => hour_label($b['day_end'], true), 'days' => (int) $b['short_notice_days']])) ?></p>
    </div>
    <div class="cta-actions">
      <a class="btn btn-accent btn-lg" href="/book"><?= icon('calendar') ?><?= e(t('Book a date')) ?></a>
      <a class="btn btn-ghost-light btn-lg" href="tel:<?= e($c['phone_e164']) ?>"><?= icon('phone') ?><?= e(t('Call us')) ?></a>
    </div>
  </div>
</section>

<section class="section" id="contact" aria-labelledby="contact-title">
  <div class="container">
    <div class="section-head">
      <p class="eyebrow eyebrow-dark"><?= e(t('Contact')) ?></p>
      <h2 id="contact-title"><?= e(t('Talk to us')) ?></h2>
      <p><?= e(t('WhatsApp is the fastest way to reach us. Send a photo of your wall and we will help you plan your print.')) ?></p>
    </div>
    <div class="contact-grid">
      <a class="contact-card is-primary" href="<?= e(whatsapp_url(t('Hi N One Creations, I have a question about wall printing.'))) ?>" target="_blank" rel="noopener">
        <span class="contact-icon"><?= icon('chat') ?></span>
        <span class="contact-label">WhatsApp</span><span class="contact-value"><?= e($c['phone_display']) ?></span>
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
      <a class="contact-card" href="/contact">
        <span class="contact-icon"><?= icon('chat') ?></span>
        <span class="contact-label"><?= e(t('Message')) ?></span><span class="contact-value"><?= e(t('Send us a message')) ?></span>
      </a>
      <div class="contact-card is-static contact-card-wide">
        <span class="contact-icon"><?= icon('pin') ?></span>
        <span class="contact-label"><?= e(t('Based in')) ?></span><span class="contact-value"><?= e(t('{city}, {country} · serving all island', ['city' => t($c['city']), 'country' => t($c['country'])])) ?></span>
      </div>
    </div>
  </div>
</section>

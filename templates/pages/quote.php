<?php $p = site('pricing'); ?>
<section class="page-hero">
  <div class="container">
    <nav class="breadcrumbs" aria-label="<?= e(t('Breadcrumb')) ?>"><a href="/"><?= e(t('Home')) ?></a><span aria-hidden="true">/</span><span aria-current="page"><?= e(t('Instant quote')) ?></span></nav>
    <h1><?= e(t('Instant wall printing quote')) ?></h1>
    <p class="lead"><?= e(t('Work out your cost in seconds at {rate} per square foot, then send it to us on WhatsApp. You can also preview a design on a wall below.', ['rate' => rupees($p['rate_per_sqft'])])) ?></p>
  </div>
</section>
<section class="section section-tight">
  <div class="container narrow">
    <?php partial('quote-card', ['quote' => $quote, 'walls' => $walls, 'headingTag' => 'h2']); ?>
    <p class="wp-jump"><a href="#wall-preview"><?= e(t('Preview a design on a wall')) ?> &darr;</a></p>
  </div>
</section>
<?php partial('wall-preview'); ?>
<section class="section section-tight">
  <div class="container narrow">
    <div class="howto">
      <h2><?= e(t('How to measure your wall')) ?></h2>
      <ol>
        <li><?= e(t('Measure the width of the area you want printed, from side to side, in feet.')) ?></li>
        <li><?= e(t('Measure the height from bottom to top, in feet.')) ?></li>
        <li><?= e(t('Not sure? Send us a photo on WhatsApp and we will help you work it out.')) ?></li>
      </ol>
    </div>
  </div>
</section>

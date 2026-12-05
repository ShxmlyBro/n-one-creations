<?php
/** @var array $quote  result of Quote::calculate()  @var array $walls  raw input rows */
$p        = site('pricing');
$hasTotal = $quote['total'] > 0 && !$quote['errors'];
$headingTag = $headingTag ?? 'h2';
?>
<div class="quote-card" id="calculator">
  <div class="quote-head">
    <<?= $headingTag ?> class="quote-title"><?= e(t('Instant quote')) ?></<?= $headingTag ?>>
    <span class="rate-pill"><?= e(t('{rate} / sq ft', ['rate' => rupees($p['rate_per_sqft'])])) ?></span>
  </div>
  <form class="quote-form" action="/quote#calculator" method="get" novalidate
        data-rate="<?= (int) $p['rate_per_sqft'] ?>" data-min="<?= e((string) $p['min_side_ft']) ?>"
        data-max="<?= e((string) $p['max_side_ft']) ?>" data-max-walls="<?= (int) $p['max_walls'] ?>"
        data-wa="<?= e(site('contact.whatsapp')) ?>">
    <!-- Default action for the Enter key when JavaScript is off -->
    <button type="submit" class="visually-hidden" tabindex="-1" aria-hidden="true"><?= e(t('Calculate')) ?></button>
    <p class="quote-hint"><?= e(t('Enter your wall size in feet. Add more walls if you have several.')) ?></p>
    <div class="walls" data-walls>
      <?php foreach ($walls as $i => $wall): ?>
      <fieldset class="wall-row" data-wall>
        <legend class="wall-label"><?= t('Wall {n}', ['n' => '<span data-wall-no>' . ($i + 1) . '</span>']) ?></legend>
        <label class="field">
          <span><?= e(t('Width (ft)')) ?></span>
          <input type="text" inputmode="decimal" name="w[]" value="<?= e((string) $wall['w']) ?>" placeholder="<?= e(t('e.g. {n}', ['n' => 10])) ?>" autocomplete="off" required pattern="\d{1,4}(\.\d{1,2})?">
        </label>
        <span class="times" aria-hidden="true">&times;</span>
        <label class="field">
          <span><?= e(t('Height (ft)')) ?></span>
          <input type="text" inputmode="decimal" name="h[]" value="<?= e((string) $wall['h']) ?>" placeholder="<?= e(t('e.g. {n}', ['n' => 8])) ?>" autocomplete="off" required pattern="\d{1,4}(\.\d{1,2})?">
        </label>
        <?php if (count($walls) > 1): ?>
        <button type="submit" name="remove" value="<?= $i ?>" formnovalidate class="icon-btn remove-wall" data-remove-wall aria-label="<?= e(t('Remove wall {n}', ['n' => $i + 1])) ?>"><?= icon('x') ?></button>
        <?php endif; ?>
      </fieldset>
      <?php endforeach; ?>
    </div>
    <?php if (count($walls) < $p['max_walls']): ?>
    <button type="submit" name="add" value="1" formnovalidate class="link-btn" data-add-wall><?= icon('plus') ?><?= e(t('Add another wall')) ?></button>
    <?php endif; ?>

    <div class="quote-errors" data-errors role="alert"<?= $quote['errors'] ? '' : ' hidden' ?>>
      <?php foreach ($quote['errors'] as $err): ?><p><?= e($err) ?></p><?php endforeach; ?>
    </div>

    <div class="quote-result" data-result aria-live="polite">
      <div class="result-row"><span><?= e(t('Total area')) ?></span><strong data-area><?= $hasTotal ? e(sqft(Quote::fmt($quote['area']))) : '-' ?></strong></div>
      <div class="result-row"><span><?= e(t('Rate')) ?></span><strong><?= e(t('{rate} per sq ft', ['rate' => rupees($p['rate_per_sqft'])])) ?></strong></div>
      <div class="result-total"><span><?= e(t('Printing estimate')) ?></span><strong data-total><?= $hasTotal ? rupees($quote['total']) : 'Rs. 0' ?></strong></div>
      <p class="quote-note"><?= e(site_text('pricing.estimate_note')) ?></p>
    </div>

    <div class="quote-actions">
      <button type="submit" class="btn btn-primary" data-calc-btn><?= e(t('Calculate')) ?></button>
      <a class="btn btn-accent<?= $hasTotal ? '' : ' is-disabled' ?>" data-wa-link target="_blank" rel="noopener"
         href="<?= e($hasTotal ? whatsapp_url(Quote::whatsappMessage($quote)) : whatsapp_url()) ?>"
         <?= $hasTotal ? '' : 'aria-disabled="true"' ?>><?= icon('chat') ?><?= e(t('Send quote on WhatsApp')) ?></a>
    </div>
    <p class="quote-book"><?= e(t('Happy with the estimate?')) ?> <a href="/book<?= $hasTotal ? '?area=' . e(Quote::fmt($quote['area'])) : '' ?>" data-book-link><?= e(t('Book a date')) ?> &rarr;</a></p>
  </form>
</div>

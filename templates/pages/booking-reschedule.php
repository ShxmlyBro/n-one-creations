<section class="page-hero">
  <div class="container">
    <nav class="breadcrumbs" aria-label="<?= e(t('Breadcrumb')) ?>"><a href="<?= e($path) ?>"><?= e(t('Booking {ref}', ['ref' => $b['ref']])) ?></a><span aria-hidden="true">/</span><span aria-current="page"><?= e(t('Change date')) ?></span></nav>
    <h1><?= e(t('Change your date or time')) ?></h1>
    <p class="lead"><?= e(t('Currently booked for {date} at {time}. Your new date will need to be confirmed by us again.', ['date' => date_label($b['booking_date']), 'time' => time_label($b['start_time'])])) ?></p>
  </div>
</section>
<section class="section section-tight">
  <div class="container narrow">
    <form class="panel" method="post" action="<?= e($path) ?>/reschedule" novalidate data-reschedule-form>
      <input type="hidden" name="csrf" value="<?= e($csrf) ?>">
      <input type="hidden" name="ts" value="<?= e($ts) ?>">
      <div class="hp" aria-hidden="true"><label>Leave this empty <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
      <?php if (!empty($formError)): ?><div class="alert alert-error" role="alert"><?= e($formError) ?></div><?php endif; ?>
      <?php
      $old = $old ?: ['time' => substr($b['start_time'], 0, 5)];
      $apiRef = strtolower($b['ref']);
      $apiSig = substr($path, strrpos($path, '/') + 1);
      partial('date-time-picker', compact('old', 'errors', 'slots', 'minDate', 'maxDate', 'noticeBefore', 'apiRef', 'apiSig'));
      ?>
      <div class="panel-actions">
        <a class="btn btn-outline" href="<?= e($path) ?>"><?= e(t('Keep my current date')) ?></a>
        <button type="submit" class="btn btn-accent"><?= icon('calendar') ?><?= e(t('Move my booking')) ?></button>
      </div>
    </form>
  </div>
</section>
<script src="<?= asset('js/booking.js') ?>" defer></script>

<section class="section">
  <div class="container narrow center">
    <p class="eyebrow eyebrow-dark"><?= e(t('Sorry')) ?></p>
    <h1><?= e(t($heading ?? 'Online booking is temporarily unavailable')) ?></h1>
    <p><?= e(t($text ?? "Our booking system couldn't be reached just now. Please try again in a few minutes, or book directly with us.")) ?></p>
    <p class="btn-row center-row">
      <a class="btn btn-accent" href="<?= e(whatsapp_url(t('Hi N One Creations, I would like to book a date for wall printing.'))) ?>" target="_blank" rel="noopener"><?= icon('chat') ?><?= e(t('Book on WhatsApp')) ?></a>
      <a class="btn btn-primary" href="tel:<?= e(site('contact.phone_e164')) ?>"><?= icon('phone') ?><?= e(t('Call us')) ?></a>
    </p>
  </div>
</section>

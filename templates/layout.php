<?php
/** @var string $content */
$title       = $title ?? site('name');
$description = $description ?? site_text('description');
$canonical   = isset($canonical) ? base_url($canonical) : null;
$c           = site('contact');
?><!doctype html>
<html lang="<?= lang() === 'si' ? 'si-LK' : 'en-LK' ?>"<?= current_theme() ? ' data-theme="' . current_theme() . '"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($description) ?>">
<?php if (!empty($noindex)): ?><meta name="robots" content="noindex, follow"><?php endif; ?>
<?php if ($canonical): ?><link rel="canonical" href="<?= e($canonical) ?>"><?php endif; ?>
<meta name="theme-color" content="#013B64">
<meta name="color-scheme" content="light dark">
<link rel="icon" type="image/png" sizes="32x32" href="/favicon-32.png">
<link rel="apple-touch-icon" href="/apple-touch-icon.png">
<link rel="preload" href="/assets/fonts/montserrat-latin-700-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/inter-latin-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<?php if (lang() === 'si'): ?>
<link rel="preload" href="/assets/fonts/noto-sans-sinhala-sinhala-400-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/noto-sans-sinhala-sinhala-600-normal.woff2" as="font" type="font/woff2" crossorigin>
<link rel="preload" href="/assets/fonts/noto-sans-sinhala-sinhala-700-normal.woff2" as="font" type="font/woff2" crossorigin>
<?php endif; ?>
<link rel="stylesheet" href="<?= asset('css/main.css') ?>">
<meta property="og:type" content="website">
<meta property="og:site_name" content="<?= e(site('name')) ?>">
<meta property="og:title" content="<?= e($title) ?>">
<meta property="og:description" content="<?= e($description) ?>">
<meta property="og:image" content="<?= e(base_url('assets/img/og-image.jpg')) ?>">
<?php if ($canonical): ?><meta property="og:url" content="<?= e($canonical) ?>"><?php endif; ?>
<script type="application/ld+json"><?= json_encode([
    '@context'    => 'https://schema.org',
    '@type'       => 'LocalBusiness',
    'name'        => site('name'),
    'description' => site_text('description'),
    'url'         => base_url('/'),
    'logo'        => base_url('assets/img/logo-full.png'),
    'image'       => base_url('assets/img/og-image.jpg'),
    'telephone'   => $c['phone_e164'],
    'email'       => $c['email'],
    'address'     => ['@type' => 'PostalAddress', 'addressLocality' => $c['city'], 'addressCountry' => 'LK'],
    'areaServed'  => ['@type' => 'Country', 'name' => 'Sri Lanka'],
    'sameAs'      => array_values(array_filter([$c['instagram'], $c['facebook'] ?? null])),
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) ?></script>
<?= js_i18n() ?><script src="<?= asset('js/site.js') ?>" defer></script>
<script src="<?= asset('js/theme.js') ?>" defer></script>
</head>
<body<?= empty($hideMobileBar) ? '' : ' class="no-mobile-bar"' ?>>
<?php partial('icons'); ?>
<a class="skip-link" href="#main"><?= e(t('Skip to content')) ?></a>
<?php partial('header', ['isHome' => !empty($isHome)]); ?>
<main id="main">
<?= $content ?>
</main>
<?php partial('footer', ['isHome' => !empty($isHome)]); ?>
<?php if (empty($hideMobileBar)): partial('mobile-bar'); endif; ?>
</body>
</html>

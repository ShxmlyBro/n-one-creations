<?php
declare(strict_types=1);

$router = new Router();

$router->get('/', function (): void {
    $quote = Quote::calculate([['w' => '', 'h' => '']], site('pricing'));
    render('pages/home', [
        'title'       => site('name') . ' | ' . t('Wall Printing in Sri Lanka'),
        'description' => site_text('description'),
        'canonical'   => '/',
        'quote'       => $quote,
        'walls'       => [['w' => '', 'h' => '']],
        'isHome'      => true,
    ]);
});

// Works without JavaScript: the form submits here with ?w[]=..&h[]=..
$router->get('/quote', function (): void {
    $walls = Quote::wallsFromRequest($_GET);
    // No-JS support for the "add" and "remove" wall buttons
    if (isset($_GET['remove']) && ctype_digit((string) $_GET['remove']) && count($walls) > 1) {
        array_splice($walls, (int) $_GET['remove'], 1);
    }
    $walls = array_slice($walls, 0, site('pricing.max_walls'));
    if (isset($_GET['add']) && count($walls) < site('pricing.max_walls')) {
        $walls[] = ['w' => '', 'h' => ''];
    }
    if (!$walls) {
        $walls = [['w' => '', 'h' => '']];
    }
    $walls = array_map(fn ($w) => ['w' => is_scalar($w['w']) ? substr((string) $w['w'], 0, 10) : '', 'h' => is_scalar($w['h']) ? substr((string) $w['h'], 0, 10) : ''], $walls);
    $quote = Quote::calculate($walls, site('pricing'));
    render('pages/quote', [
        'title'       => t('Instant Wall Printing Quote') . ' | ' . site('name'),
        'description' => t('Work out the cost of printing your wall in seconds. Rs. {rate} per square foot, anywhere in Sri Lanka.', ['rate' => (int) site('pricing.rate_per_sqft')]),
        'canonical'   => '/quote',
        'quote'       => $quote,
        'walls'       => $walls,
        'noindex'     => !empty($_GET),
    ]);
});

require APP_ROOT . '/app/booking-routes.php';
require APP_ROOT . '/app/contact-routes.php';
require APP_ROOT . '/app/admin-routes.php';
require APP_ROOT . '/app/install-routes.php';

// Theme switch without JavaScript: sets the cookie and returns to the page
$router->get('/theme', function (): void {
    $set = (string) ($_GET['set'] ?? '');
    $back = (string) ($_GET['back'] ?? '/');
    if (!str_starts_with($back, '/') || str_starts_with($back, '//') || str_contains($back, '\\')) {
        $back = '/';
    }
    if (in_array($set, ['light', 'dark'], true)) {
        setcookie('theme', $set, ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'secure' => str_starts_with((string) env('APP_URL', ''), 'https://')]);
    }
    header('X-Robots-Tag: noindex');
    redirect($back, 302);
});

// Language switch (works without JavaScript): sets the cookie and returns to the same page
$router->get('/lang', function (): void {
    $set = (string) ($_GET['set'] ?? '');
    $back = (string) ($_GET['back'] ?? '/');
    if (!str_starts_with($back, '/') || str_starts_with($back, '//') || str_contains($back, '\\') || preg_match('/[\r\n]/', $back)) {
        $back = '/';
    }
    $secure = str_starts_with((string) env('APP_URL', ''), 'https://');
    if ($set === 'si') {
        setcookie('lang', 'si', ['expires' => time() + 31536000, 'path' => '/', 'samesite' => 'Lax', 'secure' => $secure]);
    } elseif ($set === 'en') {
        setcookie('lang', '', ['expires' => time() - 3600, 'path' => '/', 'samesite' => 'Lax', 'secure' => $secure]);
    }
    header('X-Robots-Tag: noindex');
    header('Cache-Control: no-store');
    redirect($back, 302);
});

$router->get('/privacy', function (): void {
    render('pages/privacy', [
        'title'       => t('Privacy Notice') . ' | ' . site('name'),
        'description' => t('How N One Creations collects, uses and protects your personal information.'),
        'canonical'   => '/privacy',
    ]);
});

$router->get('/robots.txt', function (): void {
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /install\nDisallow: /owner/\nDisallow: /booking/\nDisallow: /api/\nAllow: /\n\nSitemap: " . base_url('sitemap.xml') . "\n";
});

$router->get('/sitemap.xml', function (): void {
    header('Content-Type: application/xml; charset=utf-8');
    $pages = ['/', '/quote', '/book', '/contact', '/privacy'];
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($pages as $p) {
        echo '  <url><loc>' . e(base_url($p)) . "</loc></url>\n";
    }
    echo '</urlset>';
});

$router->dispatch($_SERVER['REQUEST_METHOD'] ?? 'GET', $_SERVER['REQUEST_URI'] ?? '/');

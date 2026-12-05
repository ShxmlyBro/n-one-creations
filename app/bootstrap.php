<?php
declare(strict_types=1);

define('APP_ROOT', dirname(__DIR__));
defined('PUBLIC_ROOT') || define('PUBLIC_ROOT', APP_ROOT . '/public');

date_default_timezone_set('Asia/Colombo');

// Minimal .env loader (no dependency needed). Values never reach the browser.
$envFile = APP_ROOT . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        $line = trim($line);
        if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
            continue;
        }
        [$k, $v] = array_map('trim', explode('=', $line, 2));
        $v = trim(preg_replace('/\s+#.*$/', '', $v), "\"'");
        $_ENV[$k] = $v;
    }
}

require APP_ROOT . '/app/helpers.php';
foreach (['Lang', 'Quote', 'Router', 'Database', 'Security', 'Availability', 'Booking', 'Mailer', 'Notify', 'Enquiry', 'Settings', 'Auth', 'Migrator'] as $class) {
    require APP_ROOT . '/app/' . $class . '.php';
}

if (PHP_SAPI === 'cli') {
    return; // command-line scripts in bin/ need config and classes, not HTTP headers
}

$debug = env('APP_DEBUG', 'false') === 'true';
ini_set('display_errors', $debug ? '1' : '0');
ini_set('log_errors', '1');
ini_set('error_log', APP_ROOT . '/storage/logs/php-error.log');
error_reporting(E_ALL);

// Unexpected errors: log the details, show visitors a friendly page (never a stack trace in production)
set_exception_handler(function (Throwable $e) use ($debug): void {
    error_log('Uncaught ' . get_class($e) . ': ' . $e->getMessage() . ' in ' . $e->getFile() . ':' . $e->getLine());
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    if ($debug) {
        echo '<pre>' . htmlspecialchars((string) $e) . '</pre>';
        return;
    }
    $phone = '+94 74 090 5189';
    try {
        $phone = (string) site('contact.phone_display');
    } catch (Throwable $ignored) {
    }
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Something went wrong</title>'
        . '<style>body{font-family:system-ui,sans-serif;max-width:560px;margin:15vh auto;padding:0 1.5rem;color:#1F2A33;line-height:1.6}h1{color:#013B64}a{color:#0A4C7C}</style></head><body>'
        . '<h1>Sorry, something went wrong</h1><p>Please try again in a few minutes. If you were making a booking, you can also WhatsApp or call us on '
        . htmlspecialchars($phone) . '.</p><p><a href="/">Back to the homepage</a></p></body></html>';
});

// Security headers (also set in .htaccess for static files).
header_remove('X-Powered-By');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self'; script-src 'self'; font-src 'self'; connect-src 'self'; form-action 'self'; frame-ancestors 'none'; base-uri 'self'; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('X-Frame-Options: DENY');
header('Vary: Cookie'); // pages differ by the language (and theme) cookie

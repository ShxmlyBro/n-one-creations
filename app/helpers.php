<?php
declare(strict_types=1);

/** Escape for HTML output. Use on every dynamic value printed in templates. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function env(string $key, ?string $default = null): ?string
{
    $v = $_ENV[$key] ?? getenv($key);
    return ($v === false || $v === null || $v === '') ? $default : (string) $v;
}

function site(?string $path = null, mixed $default = null): mixed
{
    static $site = null;
    if ($site === null) {
        $site = require APP_ROOT . '/config/site.php';
        // Values saved in Admin > Settings override the defaults in config/site.php
        foreach (Settings::overrides() as $key => $value) {
            $ref = &$site;
            foreach (explode('.', $key) as $part) {
                if (!is_array($ref)) {
                    continue 2;
                }
                $ref = &$ref[$part];
            }
            $ref = $value;
            unset($ref);
        }
    }
    if ($path === null) {
        return $site;
    }
    $value = $site;
    foreach (explode('.', $path) as $key) {
        if (!is_array($value) || !array_key_exists($key, $value)) {
            return $default;
        }
        $value = $value[$key];
    }
    return $value;
}

function base_url(string $path = ''): string
{
    return rtrim((string) env('APP_URL', ''), '/') . '/' . ltrim($path, '/');
}

/** Asset URL with a file-modified-time version so browsers can cache aggressively. */
function asset(string $path): string
{
    $file = PUBLIC_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 0;
    return '/assets/' . ltrim($path, '/') . '?v=' . $v;
}

function rupees(float|int $amount): string
{
    return 'Rs. ' . number_format((float) $amount, 0, '.', ',');
}

function whatsapp_url(string $message = ''): string
{
    $url = 'https://wa.me/' . site('contact.whatsapp');
    return $message === '' ? $url : $url . '?text=' . rawurlencode($message);
}

function render(string $template, array $data = [], ?string $layout = 'layout'): void
{
    extract($data, EXTR_SKIP);
    ob_start();
    require APP_ROOT . '/templates/' . $template . '.php';
    $content = ob_get_clean();
    if ($layout === null) {
        echo $content;
        return;
    }
    require APP_ROOT . '/templates/' . $layout . '.php';
}

function partial(string $name, array $data = []): void
{
    extract($data, EXTR_SKIP);
    require APP_ROOT . '/templates/partials/' . $name . '.php';
}

/** Small inline SVG icon from the sprite in templates/partials/icons.php */
function icon(string $name, string $class = 'icon'): string
{
    return '<svg class="' . e($class) . '" aria-hidden="true" focusable="false"><use href="#i-' . e($name) . '"></use></svg>';
}

/* ---------- Booking helpers ---------- */

function old(array $old, string $key, string $default = ''): string
{
    $v = $old[$key] ?? $default;
    return is_scalar($v) ? (string) $v : $default;
}

function json_response(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_SLASHES);
}

function redirect(string $path, int $status = 303): void
{
    header('Location: ' . $path, true, $status);
}

/* ---------- Theme (light / dark) ---------- */

/** 'light', 'dark' or null (follow the device setting). Stored in a cookie by the header toggle. */
function current_theme(): ?string
{
    $t = $_COOKIE['theme'] ?? null;
    return in_array($t, ['light', 'dark'], true) ? $t : null;
}

/** Theme toggle button. Works without JavaScript (link to /theme); theme.js switches instantly. */
function theme_toggle(): string
{
    $back = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
    $next = current_theme() === 'dark' ? 'light' : 'dark';
    return '<a class="theme-toggle" href="/theme?set=' . $next . '&amp;back=' . e(rawurlencode($back)) . '" data-theme-toggle rel="nofollow"'
        . ' aria-label="' . e(t($next === 'dark' ? 'Switch to dark mode' : 'Switch to light mode')) . '" title="' . e(t('Switch light / dark mode')) . '">'
        . icon('moon', 'icon icon-moon') . icon('sun', 'icon icon-sun') . '</a>';
}

/** Escapes text and turns *words* into an orange highlight (used for the homepage headline). */
function highlight(string $text): string
{
    return preg_replace('/\*([^*]+)\*/', '<span class="hl">$1</span>', e($text));
}

/** Parses an admin-entered rupee amount ("2500", "Rs. 2,500"). Empty means "not set" (null). */
function parse_rupees(mixed $raw, array &$errors, string $key): ?int
{
    $str = is_scalar($raw) ? trim((string) $raw) : '';
    if ($str === '') {
        return null;
    }
    $clean = preg_replace('/^(rs\.?|lkr)\s*/i', '', str_replace([',', ' '], '', $str));
    if (!preg_match('/^\d{1,9}$/', $clean)) {
        $errors[$key] = 'Enter the amount in rupees as a whole number, e.g. 2500.';
        return null;
    }
    return (int) $clean;
}

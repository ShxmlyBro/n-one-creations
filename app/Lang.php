<?php
declare(strict_types=1);

/**
 * English / Sinhala. The site is written in English; translations/si.php maps each English
 * text to its Sinhala version. The visitor's choice is kept in the `lang` cookie
 * (set by the සිංහල / English button). Same page addresses for both languages.
 *
 * Stays English no matter what: the admin panel, the installer and all emails.
 */
final class Lang
{
    private static ?string $forced = null;
    private static ?array $si = null;

    /** 'en' or 'si' for the current request. */
    public static function current(): string
    {
        if (self::$forced !== null) {
            return self::$forced;
        }
        if (PHP_SAPI === 'cli' && !isset($_SERVER['REQUEST_URI'])) {
            return 'en';
        }
        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        if (str_starts_with($path, '/admin') || str_starts_with($path, '/install')) {
            return 'en';
        }
        return ($_COOKIE['lang'] ?? '') === 'si' ? 'si' : 'en';
    }

    /** Temporarily force a language (emails use 'en'). Returns the previous forced value. */
    public static function force(?string $lang): ?string
    {
        $prev = self::$forced;
        self::$forced = $lang;
        return $prev;
    }

    /** ['php' => [...], 'js' => [...]] */
    public static function dict(): array
    {
        return self::$si ??= require APP_ROOT . '/translations/si.php';
    }

    public static function translate(string $text): string
    {
        if (self::current() !== 'si') {
            return $text;
        }
        $d = self::dict();
        return $d['php'][$text] ?? $d['js'][$text] ?? $text;
    }
}

/** Translate an English text for the current visitor. {name} placeholders are filled from $vars. */
function t(string $text, array $vars = []): string
{
    $out = Lang::translate($text);
    foreach ($vars as $k => $v) {
        $out = str_replace('{' . $k . '}', (string) $v, $out);
    }
    return $out;
}

function lang(): string
{
    return Lang::current();
}

/** Editable website text (Admin > Settings). Sinhala visitors get the Sinhala version. */
function site_text(string $key): string
{
    if (Lang::current() === 'si') {
        $si = site('si.' . $key);
        if (is_string($si) && $si !== '') {
            return $si;
        }
    }
    return (string) site($key);
}

/** "3 to 5" (job length setting) shown as "3 - 5" in Sinhala sentences. */
function job_hours(): string
{
    $h = (string) site('booking.job_hours');
    return Lang::current() === 'si' ? str_replace(' to ', ' - ', $h) : $h;
}

/** The සිංහල / English button. Works without JavaScript: /lang sets the cookie and comes back. */
function lang_toggle(): string
{
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $si = Lang::current() === 'si';
    $next = $si ? 'en' : 'si';
    $href = '/lang?set=' . $next . '&back=' . rawurlencode($uri);
    return $si
        ? '<a class="lang-toggle" href="' . e($href) . '" rel="nofollow" lang="en" hreflang="en" title="Switch to English">English</a>'
        : '<a class="lang-toggle lang-toggle-si" href="' . e($href) . '" rel="nofollow" lang="si" hreflang="si" title="සිංහලෙන් බලන්න (View in Sinhala)">සිංහල</a>';
}

/** Translations used by the JavaScript files, printed as a JSON data block (not executed). */
function js_i18n(): string
{
    if (Lang::current() !== 'si') {
        return '';
    }
    $json = json_encode(Lang::dict()['js'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP);
    return '<script type="application/json" id="noc-i18n">' . $json . "</script>\n";
}

/* ---------- Dates and times in the visitor's language ---------- */

const SI_MONTHS = ['January' => 'ජනවාරි', 'February' => 'පෙබරවාරි', 'March' => 'මාර්තු', 'April' => 'අප්‍රේල්', 'May' => 'මැයි', 'June' => 'ජූනි',
    'July' => 'ජූලි', 'August' => 'අගෝස්තු', 'September' => 'සැප්තැම්බර්', 'October' => 'ඔක්තෝබර්', 'November' => 'නොවැම්බර්', 'December' => 'දෙසැම්බර්'];
const SI_DAYS = ['Sunday' => 'ඉරිදා', 'Monday' => 'සඳුදා', 'Tuesday' => 'අඟහරුවාදා', 'Wednesday' => 'බදාදා', 'Thursday' => 'බ්‍රහස්පතින්දා',
    'Friday' => 'සිකුරාදා', 'Saturday' => 'සෙනසුරාදා'];

/** Long date: "Friday, 4 December 2026" / "2026 දෙසැම්බර් 4, සිකුරාදා". */
function date_label(string $ymd, string $format = 'l, j F Y'): string
{
    $ts = strtotime($ymd);
    if (Lang::current() !== 'si') {
        return date($format, $ts);
    }
    $s = date('Y', $ts) . ' ' . SI_MONTHS[date('F', $ts)] . ' ' . date('j', $ts);
    return str_contains($format, 'l') ? $s . ', ' . SI_DAYS[date('l', $ts)] : $s;
}

/** "8:00 am" / "පෙ.ව. 8:00" */
function time_label(string $time): string
{
    $ts = strtotime('2000-01-01 ' . $time);
    if (Lang::current() !== 'si') {
        return date('g:i a', $ts);
    }
    return (date('G', $ts) < 12 ? 'පෙ.ව.' : 'ප.ව.') . ' ' . date('g:i', $ts);
}

/** Hour only: "8am" / "8 am" (spaced) / "පෙ.ව. 8" */
function hour_label(string $time, bool $spaced = false): string
{
    $ts = strtotime('2000-01-01 ' . $time);
    if (Lang::current() !== 'si') {
        return date($spaced ? 'g a' : 'ga', $ts);
    }
    return (date('G', $ts) < 12 ? 'පෙ.ව.' : 'ප.ව.') . ' ' . date('g', $ts);
}

/** "80 sq ft" / "වර්ග අඩි 80" */
function sqft(string|int|float $n): string
{
    return t('{n} sq ft', ['n' => is_string($n) ? $n : Quote::fmt((float) $n)]);
}

<?php
declare(strict_types=1);

/** Sessions, CSRF, signed values, spam traps and rate limiting. */
final class Security
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || str_starts_with((string) env('APP_URL', ''), 'https://');
        session_name('noc_session');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'secure'   => $https,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    public static function csrfToken(): string
    {
        self::startSession();
        return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
    }

    public static function csrfValid(?string $token): bool
    {
        self::startSession();
        return is_string($token) && isset($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
    }

    public static function key(): string
    {
        $key = (string) env('APP_KEY', '');
        if (strlen($key) < 32) {
            throw new RuntimeException('APP_KEY is missing or too short. Run: php bin/generate-key.php');
        }
        return $key;
    }

    public static function sign(string $value, int $length = 32): string
    {
        return substr(hash_hmac('sha256', $value, self::key()), 0, $length);
    }

    public static function verify(string $value, ?string $signature, int $length = 32): bool
    {
        return is_string($signature) && hash_equals(self::sign($value, $length), $signature);
    }

    /** Hidden form field value proving when the form was rendered. */
    public static function formTimestamp(): string
    {
        $t = (string) time();
        return $t . '.' . self::sign('form-ts:' . $t, 16);
    }

    /** Rejects forms submitted faster than a human could, or very stale ones. */
    public static function formTimestampValid(?string $value, int $minSeconds = 3, int $maxSeconds = 86400): bool
    {
        if (!is_string($value) || !preg_match('/^(\d{10})\.([a-f0-9]{16})$/', $value, $m)) {
            return false;
        }
        if (!self::verify('form-ts:' . $m[1], $m[2], 16)) {
            return false;
        }
        $age = time() - (int) $m[1];
        return $age >= $minSeconds && $age <= $maxSeconds;
    }

    public static function ipHash(): string
    {
        return hash_hmac('sha256', $_SERVER['REMOTE_ADDR'] ?? 'unknown', self::key());
    }

    /** Returns false when the limit for this action and visitor is used up. */
    public static function rateLimit(string $action, int $max, int $windowSeconds): bool
    {
        $k = hash('sha256', $action . '|' . self::ipHash());
        $pdo = Database::pdo();
        $pdo->prepare('DELETE FROM rate_limits WHERE reset_at < NOW()')->execute();
        $pdo->prepare(
            'INSERT INTO rate_limits (k, hits, reset_at) VALUES (?, 1, NOW() + INTERVAL ? SECOND)
             ON DUPLICATE KEY UPDATE hits = hits + 1'
        )->execute([$k, $windowSeconds]);
        $stmt = $pdo->prepare('SELECT hits FROM rate_limits WHERE k = ?');
        $stmt->execute([$k]);
        return (int) $stmt->fetchColumn() <= $max;
    }

    public static function flash(string $key, ?string $message = null): ?string
    {
        self::startSession();
        if ($message !== null) {
            $_SESSION['flash'][$key] = $message;
            return null;
        }
        $value = $_SESSION['flash'][$key] ?? null;
        unset($_SESSION['flash'][$key]);
        return $value;
    }
}

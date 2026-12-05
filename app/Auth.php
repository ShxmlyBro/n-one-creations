<?php
declare(strict_types=1);

/** Admin accounts and login sessions. */
final class Auth
{
    private const IDLE_SECONDS = 7200;        // logged out after 2 hours without activity
    private const MIN_PASSWORD = 10;

    private static ?array $user = null;
    private static bool $loaded = false;

    /** The logged-in admin, or null. */
    public static function user(): ?array
    {
        if (self::$loaded) {
            return self::$user;
        }
        self::$loaded = true;
        Security::startSession();
        $id = $_SESSION['admin_id'] ?? null;
        if (!$id) {
            return null;
        }
        if (time() - (int) ($_SESSION['admin_seen'] ?? 0) > self::IDLE_SECONDS) {
            self::logout();
            return null;
        }
        $stmt = Database::pdo()->prepare('SELECT id, name, email, is_active, must_change_password FROM admins WHERE id = ?');
        $stmt->execute([$id]);
        $user = $stmt->fetch();
        // Session ends if the account was deactivated or its password changed elsewhere
        if (!$user || !$user['is_active'] || ($_SESSION['admin_pw'] ?? '') !== self::passwordStamp((int) $id)) {
            self::logout();
            return null;
        }
        $_SESSION['admin_seen'] = time();
        return self::$user = $user;
    }

    /** Returns null on success, or an error message. */
    public static function attempt(string $email, string $password): ?string
    {
        $email = strtolower(trim($email));
        $ipOk = Security::rateLimit('login-ip', 10, 900);
        $emailOk = Security::rateLimit('login:' . $email, 5, 900);
        if (!$ipOk || !$emailOk) {
            return 'Too many login attempts. Please wait 15 minutes and try again.';
        }
        $stmt = Database::pdo()->prepare('SELECT * FROM admins WHERE email = ?');
        $stmt->execute([$email]);
        $admin = $stmt->fetch();
        // Always run a hash check so response time doesn't reveal which emails exist
        $hash = $admin['password_hash'] ?? '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG';
        $valid = password_verify($password, $hash);
        if (!$admin || !$valid || !$admin['is_active']) {
            return 'Email or password is incorrect.';
        }
        if (password_needs_rehash($admin['password_hash'], self::algo())) {
            self::setPassword((int) $admin['id'], $password, (bool) $admin['must_change_password']);
        }
        session_regenerate_id(true);           // prevents session fixation
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_seen'] = time();
        $_SESSION['admin_pw'] = self::passwordStamp((int) $admin['id']);
        Database::pdo()->prepare('UPDATE admins SET last_login_at = NOW() WHERE id = ?')->execute([$admin['id']]);
        self::$loaded = false;
        return null;
    }

    public static function logout(): void
    {
        Security::startSession();
        unset($_SESSION['admin_id'], $_SESSION['admin_seen'], $_SESSION['admin_pw']);
        session_regenerate_id(true);
        self::$user = null;
    }

    public static function passwordProblem(string $password): ?string
    {
        if (mb_strlen($password) < self::MIN_PASSWORD) {
            return 'Use at least ' . self::MIN_PASSWORD . ' characters.';
        }
        if (mb_strlen($password) > 200) {
            return 'That password is too long.';
        }
        return null;
    }

    public static function create(string $name, string $email, string $password, bool $mustChange = true): int
    {
        $pdo = Database::pdo();
        $pdo->prepare('INSERT INTO admins (name, email, password_hash, must_change_password) VALUES (?, ?, ?, ?)')
            ->execute([$name, strtolower(trim($email)), password_hash($password, self::algo()), (int) $mustChange]);
        return (int) $pdo->lastInsertId();
    }

    public static function setPassword(int $id, string $password, bool $mustChange = false): void
    {
        Database::pdo()->prepare('UPDATE admins SET password_hash = ?, must_change_password = ? WHERE id = ?')
            ->execute([password_hash($password, self::algo()), (int) $mustChange, $id]);
        // Keep the current admin logged in after changing their own password
        if (($_SESSION['admin_id'] ?? null) === $id) {
            $_SESSION['admin_pw'] = self::passwordStamp($id);
        }
    }

    public static function verifyPassword(int $id, string $password): bool
    {
        $stmt = Database::pdo()->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([$id]);
        return password_verify($password, (string) $stmt->fetchColumn());
    }

    public static function all(): array
    {
        return Database::pdo()->query('SELECT id, name, email, is_active, must_change_password, last_login_at, created_at FROM admins ORDER BY is_active DESC, name')->fetchAll();
    }

    public static function activeCount(): int
    {
        return (int) Database::pdo()->query('SELECT COUNT(*) FROM admins WHERE is_active = 1')->fetchColumn();
    }

    private static function algo(): string|int
    {
        return defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    }

    /** Changes whenever the password changes, so other sessions for that admin end. */
    private static function passwordStamp(int $id): string
    {
        $stmt = Database::pdo()->prepare('SELECT password_hash FROM admins WHERE id = ?');
        $stmt->execute([$id]);
        return hash_hmac('sha256', (string) $stmt->fetchColumn(), Security::key());
    }
}

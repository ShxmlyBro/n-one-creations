<?php
declare(strict_types=1);

/** Single shared PDO connection (MySQL/MariaDB, utf8mb4, Asia/Colombo). */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo === null) {
            $dsn = sprintf(
                'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
                env('DB_HOST', '127.0.0.1'),
                env('DB_PORT', '3306'),
                env('DB_NAME', '')
            );
            try {
                self::$pdo = new PDO($dsn, env('DB_USER', ''), env('DB_PASS', ''), [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                ]);
            } catch (PDOException $e) {
                // Plain-English hint for the most common setup problems (no password is ever shown)
                $hint = match ((int) ($e->errorInfo[1] ?? $e->getCode())) {
                    1045    => 'MySQL rejected the username or password. DB_USER / DB_PASS in .env must match the MySQL user (see GUIDE.md: "Create the database").',
                    1049    => 'The database named in DB_NAME does not exist yet. Create it (see GUIDE.md) and run php bin/migrate.php.',
                    2002    => 'Could not reach MySQL. Is it running? On a Mac: brew services start mysql',
                    default => 'Could not connect to the database.',
                };
                throw new RuntimeException($hint . ' (' . $e->getMessage() . ')', 0, $e);
            }
            // Sri Lanka has no daylight saving, so a fixed offset is exact.
            self::$pdo->exec("SET time_zone = '+05:30'");
        }
        return self::$pdo;
    }

    /**
     * Run $fn inside a transaction; rolls back on any exception.
     * Deadlocks and lock timeouts are retried automatically (up to 3 attempts).
     */
    public static function transaction(callable $fn, int $attempts = 3): mixed
    {
        $pdo = self::pdo();
        for ($try = 1; ; $try++) {
            $pdo->beginTransaction();
            try {
                $result = $fn($pdo);
                $pdo->commit();
                return $result;
            } catch (Throwable $e) {
                if ($pdo->inTransaction()) {
                    $pdo->rollBack();
                }
                $retryable = $e instanceof PDOException && in_array((int) ($e->errorInfo[1] ?? 0), [1213, 1205], true);
                if (!$retryable || $try >= $attempts) {
                    throw $e;
                }
                usleep(random_int(20000, 120000)); // brief random pause before retrying
            }
        }
    }
}

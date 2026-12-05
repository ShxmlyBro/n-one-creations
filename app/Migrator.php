<?php
declare(strict_types=1);

/** Applies database/migrations/*.sql in order and remembers which ran. Used by bin/migrate.php and /install. */
final class Migrator
{
    public static function pending(): array
    {
        $pdo = self::ready();
        $done = array_flip($pdo->query('SELECT name FROM migrations')->fetchAll(PDO::FETCH_COLUMN));
        return array_values(array_filter(self::files(), fn ($f) => !isset($done[basename($f)])));
    }

    /** Runs all pending migrations. Returns the names applied. */
    public static function run(): array
    {
        $pdo = self::ready();
        $applied = [];
        foreach (self::pending() as $file) {
            $sql = (string) file_get_contents($file);
            // Split on semicolons at line ends (migrations contain no procedures)
            foreach (preg_split('/;\s*(\r?\n|$)/', $sql) as $statement) {
                $statement = trim(preg_replace('/^\s*--.*$/m', '', $statement));
                if ($statement !== '') {
                    $pdo->exec($statement);
                }
            }
            $pdo->prepare('INSERT INTO migrations (name) VALUES (?)')->execute([basename($file)]);
            $applied[] = basename($file);
        }
        return $applied;
    }

    private static function ready(): PDO
    {
        $pdo = Database::pdo();
        $pdo->exec('CREATE TABLE IF NOT EXISTS migrations (name VARCHAR(190) PRIMARY KEY, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
        return $pdo;
    }

    private static function files(): array
    {
        $files = glob(APP_ROOT . '/database/migrations/*.sql') ?: [];
        sort($files);
        return $files;
    }
}

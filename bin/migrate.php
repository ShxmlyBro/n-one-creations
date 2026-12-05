<?php
// Applies new SQL files in database/migrations/ in order. Safe to run repeatedly.
//   php bin/migrate.php
// (On hosting without a terminal, use the web installer at /install instead.)
require dirname(__DIR__) . '/app/bootstrap.php';

try {
    $applied = Migrator::run();
} catch (Throwable $e) {
    fwrite(STDERR, "\n" . $e->getMessage() . "\n\n");
    exit(1);
}
foreach ($applied as $name) {
    echo "Applied $name\n";
}
echo $applied ? "Done.\n" : "Database is up to date.\n";

<?php
// Block or unblock days in the booking calendar (until the admin panel is built).
//   php bin/block-date.php 2026-12-25 "Christmas"        block one day
//   php bin/block-date.php 2026-12-24 2026-12-31 "Leave" block a range
//   php bin/block-date.php --remove 2026-12-25           unblock
//   php bin/block-date.php --list                        show blocked days
require dirname(__DIR__) . '/app/bootstrap.php';

$args = array_slice($argv, 1);
$pdo = Database::pdo();

if (($args[0] ?? '') === '--list' || !$args) {
    foreach ($pdo->query('SELECT day, reason FROM blocked_dates WHERE day >= CURDATE() ORDER BY day') as $r) {
        echo $r['day'] . '  ' . ($r['reason'] ?? '') . "\n";
    }
    exit(0);
}
if ($args[0] === '--remove') {
    $stmt = $pdo->prepare('DELETE FROM blocked_dates WHERE day = ?');
    $stmt->execute([$args[1] ?? '']);
    echo $stmt->rowCount() ? "Unblocked {$args[1]}\n" : "That day was not blocked.\n";
    exit(0);
}

$from = $args[0];
$to = (isset($args[1]) && Availability::isValidDateString($args[1])) ? $args[1] : $from;
$reason = Availability::isValidDateString($args[1] ?? '') ? ($args[2] ?? null) : ($args[1] ?? null);
if (!Availability::isValidDateString($from) || $to < $from) {
    fwrite(STDERR, "Use dates like 2026-12-25\n");
    exit(1);
}
$stmt = $pdo->prepare('INSERT INTO blocked_dates (day, reason) VALUES (?, ?) ON DUPLICATE KEY UPDATE reason = VALUES(reason)');
for ($d = new DateTime($from); $d->format('Y-m-d') <= $to; $d->modify('+1 day')) {
    $stmt->execute([$d->format('Y-m-d'), $reason]);
    $busy = $pdo->prepare("SELECT ref FROM bookings WHERE booking_date = ? AND status IN ('pending','confirmed')");
    $busy->execute([$d->format('Y-m-d')]);
    $refs = $busy->fetchAll(PDO::FETCH_COLUMN);
    echo 'Blocked ' . $d->format('Y-m-d') . ($refs ? '  (note: existing booking ' . implode(', ', $refs) . ' is NOT cancelled)' : '') . "\n";
}

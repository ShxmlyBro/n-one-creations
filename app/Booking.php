<?php
declare(strict_types=1);

final class BookingUnavailable extends RuntimeException {}

/**
 * Booking rules and storage. Every change that touches a calendar day locks
 * that day's row first, so double booking is impossible even if two people
 * press "Submit" at the same moment.
 */
final class Booking
{
    public const ACTIVE = ['pending', 'confirmed'];

    public const STATUS_LABELS = [
        'pending'   => 'Awaiting confirmation',
        'confirmed' => 'Confirmed',
        'declined'  => 'Declined',
        'cancelled' => 'Cancelled',
        'completed' => 'Completed',
    ];

    /** Validates booking form input. Returns [cleanData, errors]. */
    public static function validate(array $in, bool $detailsRequired = true): array
    {
        $errors = [];
        $data = [];
        $str = fn (string $k, int $max) => mb_substr(trim((string) (is_scalar($in[$k] ?? null) ? $in[$k] : '')), 0, $max);

        $data['date'] = $str('date', 10);
        if (!Availability::isValidDateString($data['date'])) {
            $errors['date'] = t('Please choose a date.');
        }
        $data['time'] = $str('time', 5);
        if (!in_array($data['time'], Availability::slots(), true)) {
            $errors['time'] = t('Please choose a start time.');
        }
        if (!$detailsRequired) {
            return [$data, $errors];
        }

        $data['name'] = preg_replace('/\s+/', ' ', $str('name', 80));
        if (mb_strlen($data['name']) < 2) {
            $errors['name'] = t('Please enter your name.');
        }

        $phone = self::normalisePhone($str('phone', 20));
        $data['phone_input'] = $str('phone', 20);
        if ($phone === null) {
            $errors['phone'] = t('Please enter a valid Sri Lankan phone number, e.g. 077 123 4567.');
        }
        $data['phone'] = $phone;

        $data['email'] = $str('email', 160);
        if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = t('Please check your email address, or leave it empty.');
        }

        $data['district'] = $str('district', 40);
        if (!in_array($data['district'], site('districts'), true)) {
            $errors['district'] = t('Please choose your district.');
        }

        $data['address'] = $str('address', 300);
        if (mb_strlen($data['address']) < 5) {
            $errors['address'] = t('Please enter the address where the wall is.');
        }

        $data['area'] = $str('area', 9);
        $data['area_sqft'] = null;
        if ($data['area'] !== '') {
            if (!preg_match('/^\d{1,5}(\.\d{1,2})?$/', $data['area']) || (float) $data['area'] <= 0 || (float) $data['area'] > 40000) {
                $errors['area'] = t('Enter the wall area as a number of square feet, or leave it empty.');
            } else {
                $data['area_sqft'] = (float) $data['area'];
            }
        }

        $data['notes'] = $str('notes', 1000);
        return [$data, $errors];
    }

    /** Accepts 0771234567, 771234567, +94 77 123 4567, 94-77-123-4567. Returns +94XXXXXXXXX or null. */
    public static function normalisePhone(string $raw): ?string
    {
        $digits = preg_replace('/[\s\-().]/', '', $raw);
        if (preg_match('/^(?:\+94|0094|94|0)?([1-9]\d{8})$/', $digits, $m)) {
            return '+94' . $m[1];
        }
        return null;
    }

    public static function displayPhone(string $e164): string
    {
        $local = '0' . substr($e164, 3);
        return substr($local, 0, 3) . ' ' . substr($local, 3, 3) . ' ' . substr($local, 6);
    }

    /** Creates a pending booking and returns it. */
    public static function create(array $data): array
    {
        $salt = bin2hex(random_bytes(16));
        $rate = (int) site('pricing.rate_per_sqft');

        self::ensureDayRow($data['date']);
        $id = Database::transaction(function (PDO $pdo) use ($data, $salt, $rate) {
            self::lockDay($pdo, $data['date']);
            self::assertDayFree($pdo, $data['date']);

            $service = $pdo->query("SELECT id FROM services WHERE is_bookable = 1 ORDER BY sort_order LIMIT 1")->fetchColumn();
            if (!$service) {
                throw new RuntimeException('No bookable service configured.');
            }
            $stmt = $pdo->prepare(
                'INSERT INTO bookings (ref, service_id, booking_date, start_time, customer_name, customer_phone,
                    customer_email, district, address, area_sqft, estimate_lkr, notes, manage_salt, ip_hash, short_notice)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                self::newRef($pdo), $service, $data['date'], $data['time'] . ':00',
                $data['name'], $data['phone'], $data['email'] ?: null, $data['district'], $data['address'],
                $data['area_sqft'], $data['area_sqft'] !== null ? (int) round($data['area_sqft'] * $rate) : null,
                $data['notes'] ?: null, $salt, Security::ipHash(), (int) Availability::isShortNotice($data['date']),
            ]);
            $id = (int) $pdo->lastInsertId();
            self::log($pdo, $id, 'created', 'customer');
            return $id;
        });

        return self::find($id);
    }

    /** Customer moves their booking. It goes back to "pending" for you to approve again. */
    public static function reschedule(array $booking, string $date, string $time): array
    {
        self::ensureDayRow($date);
        Database::transaction(function (PDO $pdo) use ($booking, $date, $time) {
            self::lockDay($pdo, $date);
            $current = self::lockBooking($pdo, (int) $booking['id']);
            if (!self::customerCanChange($current)) {
                throw new BookingUnavailable(t('This booking can no longer be changed online. Please contact us.'));
            }
            self::assertDayFree($pdo, $date, (int) $booking['id']);
            $pdo->prepare("UPDATE bookings SET booking_date = ?, start_time = ?, status = 'pending', decided_at = NULL, short_notice = ? WHERE id = ?")
                ->execute([$date, $time . ':00', (int) Availability::isShortNotice($date), $booking['id']]);
            self::log($pdo, (int) $booking['id'], 'rescheduled', 'customer',
                sprintf('%s %s -> %s %s', $current['booking_date'], substr($current['start_time'], 0, 5), $date, $time));
        });
        return self::find((int) $booking['id']);
    }

    public static function cancelByCustomer(array $booking): array
    {
        return self::changeStatus($booking, 'cancelled', 'customer', ['pending', 'confirmed'], null, true);
    }

    /** Admin decisions: confirm, decline, cancel, complete. */
    public static function decide(array $booking, string $action, ?string $message, ?int $adminId = null): array
    {
        return match ($action) {
            'confirm'  => self::changeStatus($booking, 'confirmed', 'admin', ['pending'], $message, false, $adminId),
            'decline'  => self::changeStatus($booking, 'declined', 'admin', ['pending'], $message, false, $adminId),
            'cancel'   => self::changeStatus($booking, 'cancelled', 'admin', ['pending', 'confirmed'], $message, false, $adminId),
            'complete' => self::changeStatus($booking, 'completed', 'admin', ['confirmed'], $message, false, $adminId),
            'reopen'   => self::changeStatus($booking, 'pending', 'admin', ['declined', 'cancelled'], $message, false, $adminId),
            default    => throw new InvalidArgumentException('Unknown action'),
        };
    }

    /** Transport cost (agreed privately with the customer) and internal notes. */
    public static function updateAdminFields(array $booking, ?int $transport, ?string $notes, int $adminId): array
    {
        $pdo = Database::pdo();
        $pdo->prepare('UPDATE bookings SET transport_lkr = ?, admin_notes = ? WHERE id = ?')
            ->execute([$transport, $notes ?: null, $booking['id']]);
        if ($transport !== ($booking['transport_lkr'] === null ? null : (int) $booking['transport_lkr'])) {
            self::log($pdo, (int) $booking['id'], 'transport', 'admin', $transport === null ? 'Transport cleared' : 'Transport set to ' . rupees($transport), $adminId);
        }
        return self::find((int) $booking['id']);
    }

    /** Admin moves a booking. Keeps its status; only refuses a day already taken by another booking. */
    public static function moveByAdmin(array $booking, string $date, string $time, int $adminId): array
    {
        self::ensureDayRow($date);
        Database::transaction(function (PDO $pdo) use ($booking, $date, $time, $adminId) {
            self::lockDay($pdo, $date);
            $current = self::lockBooking($pdo, (int) $booking['id']);
            self::assertNoOtherBooking($pdo, $date, (int) $booking['id']);
            $pdo->prepare('UPDATE bookings SET booking_date = ?, start_time = ?, short_notice = ? WHERE id = ?')
                ->execute([$date, $time . ':00', (int) Availability::isShortNotice($date), $booking['id']]);
            self::log($pdo, (int) $booking['id'], 'moved', 'admin',
                sprintf('%s %s -> %s %s', $current['booking_date'], substr($current['start_time'], 0, 5), $date, $time), $adminId);
        });
        return self::find((int) $booking['id']);
    }

    /** Booking taken by phone or WhatsApp. Admins can use any date that has no other booking. */
    public static function createByAdmin(array $data, string $status, ?int $transport, int $adminId): array
    {
        $salt = bin2hex(random_bytes(16));
        $rate = (int) site('pricing.rate_per_sqft');
        self::ensureDayRow($data['date']);
        $id = Database::transaction(function (PDO $pdo) use ($data, $status, $transport, $salt, $rate, $adminId) {
            self::lockDay($pdo, $data['date']);
            self::assertNoOtherBooking($pdo, $data['date']);
            $service = $pdo->query('SELECT id FROM services WHERE is_bookable = 1 ORDER BY sort_order LIMIT 1')->fetchColumn();
            $pdo->prepare(
                'INSERT INTO bookings (ref, service_id, booking_date, start_time, status, source, short_notice, customer_name, customer_phone,
                    customer_email, district, address, area_sqft, estimate_lkr, transport_lkr, notes, manage_salt, decided_at)
                 VALUES (?, ?, ?, ?, ?, \'admin\', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
            )->execute([
                self::newRef($pdo), $service, $data['date'], $data['time'] . ':00', $status, (int) Availability::isShortNotice($data['date']),
                $data['name'], $data['phone'], $data['email'] ?: null, $data['district'], $data['address'],
                $data['area_sqft'], $data['area_sqft'] !== null ? (int) round($data['area_sqft'] * $rate) : null, $transport,
                $data['notes'] ?: null, $salt, $status === 'confirmed' ? date('Y-m-d H:i:s') : null,
            ]);
            $id = (int) $pdo->lastInsertId();
            self::log($pdo, $id, 'created', 'admin', 'Added by admin (' . $status . ')', $adminId);
            return $id;
        });
        return self::find($id);
    }

    /** List for the admin panel. $view: upcoming | pending | past | all. */
    public static function search(string $view, string $q = '', int $limit = 100): array
    {
        $today = Availability::today()->format('Y-m-d');
        $where = [];
        $args = [];
        switch ($view) {
            case 'pending':  $where[] = "status = 'pending'"; break;
            case 'past':     $where[] = 'booking_date < ?'; $args[] = $today; break;
            case 'all':      break;
            default:         $where[] = "booking_date >= ? AND status IN ('pending','confirmed')"; $args[] = $today;
        }
        if ($q !== '') {
            $where[] = '(ref LIKE ? OR customer_name LIKE ? OR customer_phone LIKE ? OR customer_email LIKE ?)';
            $like = '%' . addcslashes($q, '%_\\') . '%';
            $digits = preg_replace('/\D/', '', $q);
            array_push($args, $like, $like, $digits !== '' ? '%' . substr($digits, -9) . '%' : $like, $like);
        }
        $order = $view === 'past' || $view === 'all' ? 'booking_date DESC, start_time DESC' : 'booking_date, start_time';
        $sql = 'SELECT * FROM bookings' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . " ORDER BY $order LIMIT " . (int) $limit;
        $stmt = Database::pdo()->prepare($sql);
        $stmt->execute($args);
        return $stmt->fetchAll();
    }

    public static function inRange(string $from, string $to): array
    {
        $stmt = Database::pdo()->prepare("SELECT * FROM bookings WHERE booking_date BETWEEN ? AND ? AND status IN ('pending','confirmed','completed') ORDER BY booking_date, start_time");
        $stmt->execute([$from, $to]);
        return $stmt->fetchAll();
    }

    public static function countPending(): int
    {
        return (int) Database::pdo()->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
    }

    /** Permanently removes a finished booking (privacy request or clean-up). Active bookings must be cancelled first. */
    public static function deletePermanently(array $b): void
    {
        if (in_array($b['status'], self::ACTIVE, true)) {
            throw new BookingUnavailable('Cancel or decline this booking before deleting it.');
        }
        Database::pdo()->prepare('DELETE FROM bookings WHERE id = ?')->execute([$b['id']]); // history rows are removed with it
    }

    /** Printing estimate + transport, or null if either is unknown. */
    public static function total(array $b): ?int
    {
        return ($b['estimate_lkr'] !== null && $b['transport_lkr'] !== null) ? (int) $b['estimate_lkr'] + (int) $b['transport_lkr'] : null;
    }

    private static function changeStatus(array $booking, string $to, string $actor, array $allowedFrom, ?string $message, bool $checkCutoff = false, ?int $adminId = null): array
    {
        Database::transaction(function (PDO $pdo) use ($booking, $to, $actor, $allowedFrom, $message, $checkCutoff, $adminId) {
            $current = self::lockBooking($pdo, (int) $booking['id']);
            if (!in_array($current['status'], $allowedFrom, true) || ($checkCutoff && !self::customerCanChange($current))) {
                throw new BookingUnavailable('This booking can no longer be changed this way.');
            }
            // Re-opening a declined/cancelled booking must not clash with another booking on that day
            if ($to === 'pending') {
                self::assertNoOtherBooking($pdo, $current['booking_date'], (int) $current['id']);
            }
            $pdo->prepare('UPDATE bookings SET status = ?, owner_message = COALESCE(?, owner_message), decided_at = NOW() WHERE id = ?')
                ->execute([$to, $message ?: null, $booking['id']]);
            self::log($pdo, (int) $booking['id'], $to, $actor, $message ?: null, $adminId);
        });
        return self::find((int) $booking['id']);
    }

    /** Customers can change a pending/confirmed booking until N days before the date. */
    public static function customerCanChange(array $b): bool
    {
        if (!in_array($b['status'], self::ACTIVE, true)) {
            return false;
        }
        $cutoff = Availability::today()->modify('+' . (int) site('booking.cancel_cutoff_days') . ' days')->format('Y-m-d');
        return $b['booking_date'] > $cutoff;
    }

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM bookings WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function findByRef(string $ref): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM bookings WHERE ref = ?');
        $stmt->execute([strtoupper($ref)]);
        return $stmt->fetch() ?: null;
    }

    /** Customer's private link: /booking/{ref}/{signature}. Works without logging in. */
    public static function managePath(array $b): string
    {
        $ref = strtolower($b['ref']);
        return '/booking/' . $ref . '/' . Security::sign('manage:' . $ref . ':' . $b['manage_salt'], 40);
    }

    public static function findForCustomer(string $ref, string $sig): ?array
    {
        $b = self::findByRef($ref);
        if (!$b || !Security::verify('manage:' . strtolower($b['ref']) . ':' . $b['manage_salt'], $sig, 40)) {
            return null;
        }
        return $b;
    }

    public static function upcoming(): array
    {
        $stmt = Database::pdo()->prepare(
            "SELECT * FROM bookings WHERE booking_date >= ? AND status IN ('pending','confirmed')
             ORDER BY booking_date, start_time"
        );
        $stmt->execute([Availability::today()->format('Y-m-d')]);
        return $stmt->fetchAll();
    }

    public static function events(int $id): array
    {
        $stmt = Database::pdo()->prepare('SELECT e.*, a.name AS admin_name FROM booking_events e LEFT JOIN admins a ON a.id = e.admin_id WHERE e.booking_id = ? ORDER BY e.id');
        $stmt->execute([$id]);
        return $stmt->fetchAll();
    }

    /* ---------- internals ---------- */

    /** Creates the day's lock row outside any transaction (avoids deadlocks on first use of a day). */
    private static function ensureDayRow(string $date): void
    {
        Database::pdo()->prepare('INSERT IGNORE INTO booking_days (day) VALUES (?)')->execute([$date]);
    }

    /** Waits until no other booking transaction holds this day, then holds it until commit. */
    private static function lockDay(PDO $pdo, string $date): void
    {
        $pdo->prepare('SELECT day FROM booking_days WHERE day = ? FOR UPDATE')->execute([$date]);
    }

    private static function lockBooking(PDO $pdo, int $id): array
    {
        $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            throw new BookingUnavailable('Booking not found.');
        }
        return $row;
    }

    /** Must be called after lockDay(). Uses a locking read so it sees the latest committed bookings. */
    private static function assertDayFree(PDO $pdo, string $date, ?int $ignoreId = null): void
    {
        $status = Availability::dayStatus($date, $ignoreId);
        if ($status !== 'available' && $status !== 'booked') {
            throw new BookingUnavailable(t('That date is not available. Please choose another day.'));
        }
        $stmt = $pdo->prepare(
            "SELECT COUNT(*) FROM bookings WHERE booking_date = ? AND status IN ('pending','confirmed') AND id <> ? FOR UPDATE"
        );
        $stmt->execute([$date, $ignoreId ?? 0]);
        if ((int) $stmt->fetchColumn() >= (int) site('booking.jobs_per_day')) {
            throw new BookingUnavailable(t('Sorry, that date has just been booked. Please choose another day.'));
        }
    }

    private static function assertNoOtherBooking(PDO $pdo, string $date, int $ignoreId = 0): void
    {
        $stmt = $pdo->prepare("SELECT ref FROM bookings WHERE booking_date = ? AND status IN ('pending','confirmed') AND id <> ? LIMIT 1 FOR UPDATE");
        $stmt->execute([$date, $ignoreId]);
        if ($ref = $stmt->fetchColumn()) {
            throw new BookingUnavailable("That day already has booking $ref.");
        }
    }

    private static function newRef(PDO $pdo): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789'; // no 0/O/1/I
        $check = $pdo->prepare('SELECT 1 FROM bookings WHERE ref = ?');
        do {
            $ref = 'NOC-';
            for ($i = 0; $i < 6; $i++) {
                $ref .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $check->execute([$ref]);
        } while ($check->fetchColumn());
        return $ref;
    }

    private static function log(PDO $pdo, int $id, string $event, string $actor, ?string $detail = null, ?int $adminId = null): void
    {
        $pdo->prepare('INSERT INTO booking_events (booking_id, event, actor, admin_id, detail) VALUES (?, ?, ?, ?, ?)')
            ->execute([$id, $event, $actor, $adminId, $detail]);
    }
}

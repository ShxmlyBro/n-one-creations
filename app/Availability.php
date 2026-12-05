<?php
declare(strict_types=1);

/**
 * Works out which days can be booked. All dates are Y-m-d strings in Asia/Colombo.
 * Day statuses: available | booked | blocked | closed | unavailable (too soon / too far / past)
 */
final class Availability
{
    public static function rules(): array
    {
        return site('booking');
    }

    public static function today(): DateTimeImmutable
    {
        return new DateTimeImmutable('today', new DateTimeZone('Asia/Colombo'));
    }

    public static function minDate(): string
    {
        return self::today()->modify('+' . (int) self::rules()['min_days'] . ' days')->format('Y-m-d');
    }

    /** First date that is NOT short notice. Earlier dates can still be booked, with a warning. */
    public static function shortNoticeUntil(): string
    {
        return self::today()->modify('+' . (int) self::rules()['short_notice_days'] . ' days')->format('Y-m-d');
    }

    public static function isShortNotice(string $date): bool
    {
        return $date < self::shortNoticeUntil();
    }

    public static function maxDate(): string
    {
        return self::today()->modify('+' . (int) self::rules()['horizon_days'] . ' days')->format('Y-m-d');
    }

    /** Start times customers can pick, e.g. 08:00 ... 17:00 */
    public static function slots(): array
    {
        $r = self::rules();
        $start = self::minutes($r['day_start']);
        $latest = self::minutes($r['day_end']) - (int) $r['job_max_minutes'];
        $slots = [];
        for ($m = $start; $m <= $latest; $m += (int) $r['slot_step_minutes']) {
            $slots[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
        }
        return $slots;
    }

    public static function slotLabel(string $hhmm): string
    {
        return time_label($hhmm);
    }

    public static function isValidDateString(string $date): bool
    {
        $d = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        return $d !== false && $d->format('Y-m-d') === $date;
    }

    /**
     * Status for every date from $from to $to inclusive (max ~62 days per call).
     * $ignoreBookingId lets a customer reschedule without their own booking blocking them.
     */
    public static function range(string $from, string $to, ?int $ignoreBookingId = null): array
    {
        $r = self::rules();
        $min = self::minDate();
        $max = self::maxDate();
        $pdo = Database::pdo();

        $stmt = $pdo->prepare('SELECT day FROM blocked_dates WHERE day BETWEEN ? AND ?');
        $stmt->execute([$from, $to]);
        $blocked = array_flip($stmt->fetchAll(PDO::FETCH_COLUMN));

        $stmt = $pdo->prepare(
            "SELECT booking_date, COUNT(*) AS n FROM bookings
             WHERE booking_date BETWEEN ? AND ? AND status IN ('pending','confirmed') AND id <> ?
             GROUP BY booking_date"
        );
        $stmt->execute([$from, $to, $ignoreBookingId ?? 0]);
        $counts = array_column($stmt->fetchAll(), 'n', 'booking_date');

        $days = [];
        $d = new DateTimeImmutable($from);
        $end = new DateTimeImmutable($to);
        while ($d <= $end) {
            $key = $d->format('Y-m-d');
            $days[$key] = match (true) {
                $key < $min || $key > $max                                   => 'unavailable',
                !in_array((int) $d->format('w'), $r['open_weekdays'], true)  => 'closed',
                isset($blocked[$key])                                        => 'blocked',
                (int) ($counts[$key] ?? 0) >= (int) $r['jobs_per_day']       => 'booked',
                default                                                      => 'available',
            };
            $d = $d->modify('+1 day');
        }
        return $days;
    }

    public static function dayStatus(string $date, ?int $ignoreBookingId = null): string
    {
        return self::range($date, $date, $ignoreBookingId)[$date] ?? 'unavailable';
    }

    private static function minutes(string $hhmm): int
    {
        [$h, $m] = array_map('intval', explode(':', $hhmm));
        return $h * 60 + $m;
    }
}

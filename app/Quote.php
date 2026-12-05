<?php
declare(strict_types=1);

/**
 * Quote calculation. This is the single source of truth for pricing maths.
 * public/assets/js/quote.js mirrors it for instant feedback, but every
 * submitted or stored quote is recalculated here on the server.
 */
final class Quote
{
    /**
     * @param array<int, array{w: mixed, h: mixed}> $walls
     * @return array{walls: array<int, array{w: float, h: float, area: float, price: int}>, area: float, total: int, rate: int, errors: string[]}
     */
    public static function calculate(array $walls, array $pricing): array
    {
        $rate   = (int) $pricing['rate_per_sqft'];
        $min    = (float) $pricing['min_side_ft'];
        $max    = (float) $pricing['max_side_ft'];
        $limit  = (int) $pricing['max_walls'];
        $result = ['walls' => [], 'area' => 0.0, 'total' => 0, 'rate' => $rate, 'errors' => []];

        foreach (array_slice($walls, 0, $limit) as $i => $wall) {
            $w = self::toNumber($wall['w'] ?? null);
            $h = self::toNumber($wall['h'] ?? null);
            if ($w === null && $h === null) {
                continue; // empty row, ignore
            }
            if ($w === null || $h === null || $w < $min || $h < $min || $w > $max || $h > $max) {
                $result['errors'][] = t('Wall {n}: enter a width and height between {min} and {max} ft.', ['n' => $i + 1, 'min' => $min, 'max' => $max]);
                continue;
            }
            $area  = round($w * $h, 2);
            $price = (int) round($area * $rate);
            $result['walls'][] = ['w' => $w, 'h' => $h, 'area' => $area, 'price' => $price];
            $result['area']   += $area;
        }

        $result['area']  = round($result['area'], 2);
        $result['total'] = (int) round($result['area'] * $rate);
        return $result;
    }

    /** Builds the walls array from query/body params w[] and h[]. */
    public static function wallsFromRequest(array $input): array
    {
        $ws = (array) ($input['w'] ?? []);
        $hs = (array) ($input['h'] ?? []);
        $walls = [];
        foreach ($ws as $i => $w) {
            $walls[] = ['w' => $w, 'h' => $hs[$i] ?? null];
        }
        return $walls;
    }

    public static function whatsappMessage(array $q): string
    {
        $lines = [t('Hi N One Creations, I would like a wall printing quote.'), ''];
        foreach ($q['walls'] as $i => $wall) {
            $lines[] = t('Wall {n}: {w} ft x {h} ft = {a} sq ft', ['n' => $i + 1, 'w' => self::fmt($wall['w']), 'h' => self::fmt($wall['h']), 'a' => self::fmt($wall['area'])]);
        }
        $lines[] = t('Total area: {n} sq ft', ['n' => self::fmt($q['area'])]);
        $lines[] = t('Printing estimate: {total} (at Rs. {rate} per sq ft)', ['total' => rupees($q['total']), 'rate' => $q['rate']]);
        $lines[] = t('Transport: to be confirmed for my location');
        return implode("\n", $lines);
    }

    private static function toNumber(mixed $v): ?float
    {
        if (!is_scalar($v)) {
            return null;
        }
        $v = trim((string) $v);
        if ($v === '' || !preg_match('/^\d{1,4}(\.\d{1,2})?$/', $v)) {
            return null;
        }
        return (float) $v;
    }

    public static function fmt(float $n): string
    {
        return rtrim(rtrim(number_format($n, 2, '.', ','), '0'), '.');
    }
}

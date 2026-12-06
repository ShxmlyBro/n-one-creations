<?php
declare(strict_types=1);

/**
 * Editable settings. Defaults live in config/site.php; values saved in
 * Admin > Settings are stored in the `settings` table and override them.
 */
final class Settings
{
    /** Field definitions for the settings form, grouped by section. */
    public static function fields(): array
    {
        return [
            'Pricing' => [
                'pricing.rate_per_sqft'  => ['type' => 'int', 'label' => 'Printing price per sq ft (Rs.)', 'min' => 1, 'max' => 1000000],
                'pricing.transport_note' => ['type' => 'text', 'label' => 'Transport note (shown with every estimate)', 'max' => 200],
                'pricing.estimate_note'  => ['type' => 'textarea', 'label' => 'Note under the quote calculator', 'max' => 300],
            ],
            'Booking rules' => [
                'booking.open_weekdays'      => ['type' => 'weekdays', 'label' => 'Working days'],
                'booking.day_start'          => ['type' => 'time', 'label' => 'Working day starts'],
                'booking.day_end'            => ['type' => 'time', 'label' => 'Working day ends'],
                'booking.job_max_minutes'    => ['type' => 'int', 'label' => 'Longest job (minutes). Sets the latest start time', 'min' => 60, 'max' => 720],
                'booking.slot_step_minutes'  => ['type' => 'select', 'label' => 'Start times every', 'options' => [30 => '30 minutes', 60 => '1 hour', 120 => '2 hours']],
                'booking.job_hours'          => ['type' => 'text', 'label' => 'Job length shown to customers (e.g. "3 to 5")', 'max' => 20],
                'booking.short_notice_days'  => ['type' => 'int', 'label' => 'Short notice warning for dates less than this many days away', 'min' => 0, 'max' => 60],
                'booking.cancel_cutoff_days' => ['type' => 'int', 'label' => 'Customers can change or cancel online until this many days before', 'min' => 0, 'max' => 60],
                'booking.horizon_days'       => ['type' => 'int', 'label' => 'How many days ahead customers can book', 'min' => 14, 'max' => 730],
            ],
            'Contact details' => [
                'contact.phone'     => ['type' => 'phone', 'label' => 'Phone and WhatsApp number'],
                'contact.email'     => ['type' => 'email', 'label' => 'Public email address'],
                'contact.instagram' => ['type' => 'url', 'label' => 'Instagram link'],
                'contact.facebook'  => ['type' => 'facebook', 'label' => 'Facebook page link'],
                'contact.city'      => ['type' => 'text', 'label' => 'Based in (town)', 'max' => 60],
            ],
            'Website text' => [
                'tagline'                 => ['type' => 'text', 'label' => 'Tagline (footer)', 'max' => 120],
                'description'             => ['type' => 'textarea', 'label' => 'Business description (homepage and Google)', 'max' => 300],
                'content.hero_eyebrow'    => ['type' => 'text', 'label' => 'Homepage: small text above the headline', 'max' => 80],
                'content.hero_title'      => ['type' => 'text', 'label' => 'Homepage headline. Put *stars* around words to show them in orange', 'max' => 120],
                'content.services_title'  => ['type' => 'text', 'label' => 'Services section heading', 'max' => 120],
                'content.services_intro'  => ['type' => 'textarea', 'label' => 'Services section intro', 'max' => 300],
                'content.feature1_title'  => ['type' => 'text', 'label' => 'Card 1 title', 'max' => 60],
                'content.feature1_text'   => ['type' => 'textarea', 'label' => 'Card 1 text', 'max' => 200],
                'content.feature2_title'  => ['type' => 'text', 'label' => 'Card 2 title', 'max' => 60],
                'content.feature2_text'   => ['type' => 'textarea', 'label' => 'Card 2 text', 'max' => 200],
                'content.feature3_title'  => ['type' => 'text', 'label' => 'Card 3 title', 'max' => 60],
                'content.feature3_text'   => ['type' => 'textarea', 'label' => 'Card 3 text', 'max' => 200],
            ],
            // Shown to visitors who switch the site to Sinhala. If you change the English text above, update these too.
            'Website text in Sinhala' => [
                'si.tagline'                 => ['type' => 'text', 'label' => 'Tagline (footer)', 'max' => 120],
                'si.description'             => ['type' => 'textarea', 'label' => 'Business description (homepage and Google)', 'max' => 400],
                'si.content.hero_eyebrow'    => ['type' => 'text', 'label' => 'Homepage: small text above the headline', 'max' => 100],
                'si.content.hero_title'      => ['type' => 'text', 'label' => 'Homepage headline. Put *stars* around words to show them in orange', 'max' => 150],
                'si.content.services_title'  => ['type' => 'text', 'label' => 'Services section heading', 'max' => 150],
                'si.content.services_intro'  => ['type' => 'textarea', 'label' => 'Services section intro', 'max' => 400],
                'si.content.feature1_title'  => ['type' => 'text', 'label' => 'Card 1 title', 'max' => 80],
                'si.content.feature1_text'   => ['type' => 'textarea', 'label' => 'Card 1 text', 'max' => 300],
                'si.content.feature2_title'  => ['type' => 'text', 'label' => 'Card 2 title', 'max' => 80],
                'si.content.feature2_text'   => ['type' => 'textarea', 'label' => 'Card 2 text', 'max' => 300],
                'si.content.feature3_title'  => ['type' => 'text', 'label' => 'Card 3 title', 'max' => 80],
                'si.content.feature3_text'   => ['type' => 'textarea', 'label' => 'Card 3 text', 'max' => 300],
                'si.pricing.transport_note'  => ['type' => 'text', 'label' => 'Transport note (shown with every estimate)', 'max' => 250],
                'si.pricing.estimate_note'   => ['type' => 'textarea', 'label' => 'Note under the quote calculator', 'max' => 400],
            ],
        ];
    }

    /** Saved overrides as [dotted.key => value]. Empty if the database is unavailable. */
    public static function overrides(): array
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }
        try {
            $rows = Database::pdo()->query('SELECT k, v FROM settings')->fetchAll(PDO::FETCH_KEY_PAIR);
            $cache = array_map(fn ($v) => json_decode($v, true), $rows);
        } catch (Throwable $e) {
            $cache = []; // site still works with config defaults
        }
        return $cache;
    }

    /** Current value of a field for the form (phone shown in local format). */
    public static function formValue(string $key): string|array
    {
        if ($key === 'contact.phone') {
            return Booking::displayPhone((string) site('contact.phone_e164'));
        }
        $v = site($key);
        return is_array($v) ? $v : (string) $v;
    }

    /** Validates the posted form. Returns [values to save, errors]. */
    public static function validate(array $in): array
    {
        $save = [];
        $errors = [];
        foreach (self::fields() as $fields) {
            foreach ($fields as $key => $f) {
                $name = str_replace('.', '__', $key);
                $raw = $in[$name] ?? null;
                $str = is_scalar($raw) ? trim((string) $raw) : '';
                switch ($f['type']) {
                    case 'int':
                        if (!preg_match('/^\d+$/', $str) || (int) $str < $f['min'] || (int) $str > $f['max']) {
                            $errors[$name] = "Enter a whole number from {$f['min']} to {$f['max']}.";
                        } else {
                            $save[$key] = (int) $str;
                        }
                        break;
                    case 'text':
                    case 'textarea':
                        if ($str === '' || mb_strlen($str) > $f['max']) {
                            $errors[$name] = "Required, up to {$f['max']} characters.";
                        } else {
                            $save[$key] = $str;
                        }
                        break;
                    case 'time':
                        if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $str)) {
                            $errors[$name] = 'Use 24-hour time, e.g. 08:00.';
                        } else {
                            $save[$key] = $str;
                        }
                        break;
                    case 'select':
                        if (!isset($f['options'][(int) $str])) {
                            $errors[$name] = 'Choose an option.';
                        } else {
                            $save[$key] = (int) $str;
                        }
                        break;
                    case 'weekdays':
                        $days = array_values(array_unique(array_map('intval', array_filter((array) $raw, fn ($d) => is_scalar($d) && preg_match('/^[0-6]$/', (string) $d)))));
                        sort($days);
                        if (!$days) {
                            $errors[$name] = 'Choose at least one working day.';
                        } else {
                            $save[$key] = $days;
                        }
                        break;
                    case 'phone':
                        $e164 = Booking::normalisePhone($str);
                        if ($e164 === null) {
                            $errors[$name] = 'Enter a Sri Lankan number, e.g. 074 090 5189.';
                        } else {
                            $save['contact.phone_e164'] = $e164;
                            $save['contact.whatsapp'] = ltrim($e164, '+');
                            $save['contact.phone_display'] = '+94 ' . substr($e164, 3, 2) . ' ' . substr($e164, 5, 3) . ' ' . substr($e164, 8);
                        }
                        break;
                    case 'email':
                        if (!filter_var($str, FILTER_VALIDATE_EMAIL)) {
                            $errors[$name] = 'Enter a valid email address.';
                        } else {
                            $save[$key] = $str;
                        }
                        break;
                    case 'url':
                        if (!preg_match('#^https://(www\.)?instagram\.com/([A-Za-z0-9._]{1,30})/?$#', $str, $m)) {
                            $errors[$name] = 'Enter your Instagram link, e.g. https://instagram.com/n_one_creations';
                        } else {
                            $save[$key] = 'https://instagram.com/' . $m[2];
                            $save['contact.instagram_handle'] = '@' . $m[2];
                        }
                        break;
                    case 'facebook':
                        // Accepts facebook.com, www., web. and m. links; saved in one standard form
                        if (!preg_match('#^https://(www\.|web\.|m\.)?facebook\.com/([A-Za-z0-9.\-]{3,80})/?$#', $str, $m)) {
                            $errors[$name] = 'Enter your Facebook page link, e.g. https://www.facebook.com/n.one.creationslk';
                        } else {
                            $save[$key] = 'https://www.facebook.com/' . $m[2];
                            $save['contact.facebook_handle'] = $m[2];
                        }
                        break;
                }
            }
        }

        // Cross-field checks for the working day
        if (!$errors) {
            $mins = fn (string $t) => (int) substr($t, 0, 2) * 60 + (int) substr($t, 3, 2);
            $start = $mins($save['booking.day_start']);
            $end = $mins($save['booking.day_end']);
            if ($end <= $start) {
                $errors['booking__day_end'] = 'The working day must end after it starts.';
            } elseif ($end - $save['booking.job_max_minutes'] < $start) {
                $errors['booking__job_max_minutes'] = 'The longest job does not fit between the start and end of the day.';
            }
        }
        return [$save, $errors];
    }

    public static function save(array $values, int $adminId): void
    {
        $stmt = Database::pdo()->prepare(
            'INSERT INTO settings (k, v, updated_by) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v), updated_by = VALUES(updated_by)'
        );
        foreach ($values as $k => $v) {
            $stmt->execute([$k, json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), $adminId]);
        }
    }
}

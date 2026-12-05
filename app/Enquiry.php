<?php
declare(strict_types=1);

/** Contact form messages. */
final class Enquiry
{
    public const TOPICS = [
        'quote'     => 'Wall printing quote',
        'design'    => 'Design help',
        'pricing'   => 'Pricing or transport',
        'booking'   => 'An existing booking',
        'other'     => 'Something else',
    ];

    public const PREFERRED = [
        'whatsapp' => 'WhatsApp',
        'call'     => 'Phone call',
        'email'    => 'Email',
    ];

    /** Returns [cleanData, errors]. */
    public static function validate(array $in): array
    {
        $errors = [];
        $str = fn (string $k, int $max) => mb_substr(trim((string) (is_scalar($in[$k] ?? null) ? $in[$k] : '')), 0, $max);

        $d['name'] = preg_replace('/\s+/', ' ', $str('name', 80));
        if (mb_strlen($d['name']) < 2) {
            $errors['name'] = t('Please enter your name.');
        }

        $d['phone_input'] = $str('phone', 20);
        $d['phone'] = $d['phone_input'] === '' ? null : Booking::normalisePhone($d['phone_input']);
        if ($d['phone_input'] !== '' && $d['phone'] === null) {
            $errors['phone'] = t('Please enter a valid Sri Lankan phone number, e.g. 077 123 4567.');
        }

        $d['email'] = $str('email', 160);
        if ($d['email'] !== '' && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = t('Please check your email address.');
        }

        $d['preferred'] = $str('preferred', 10);
        if (!isset(self::PREFERRED[$d['preferred']])) {
            $d['preferred'] = 'whatsapp';
        }
        // We need a way to reply using the method they picked
        if ($d['phone'] === null && $d['email'] === '' && !isset($errors['phone'], $errors['email'])) {
            $errors['phone'] = t('Please give a phone number or an email address so we can reply.');
        } elseif ($d['preferred'] === 'email' && $d['email'] === '' && !isset($errors['email'])) {
            $errors['email'] = t('Please add your email address, or choose WhatsApp or a call.');
        } elseif ($d['preferred'] !== 'email' && $d['phone'] === null && !isset($errors['phone'])) {
            $errors['phone'] = t('Please add your phone number, or choose email.');
        }

        $d['topic'] = $str('topic', 20);
        if (!isset(self::TOPICS[$d['topic']])) {
            $errors['topic'] = t('Please choose what your message is about.');
        }

        $d['district'] = $str('district', 40);
        if ($d['district'] !== '' && !in_array($d['district'], site('districts'), true)) {
            $d['district'] = '';
        }

        $d['message'] = $str('message', 2000);
        if (mb_strlen($d['message']) < 10) {
            $errors['message'] = t('Please write a short message (at least 10 characters).');
        }

        return [$d, $errors];
    }

    public static function create(array $d): array
    {
        $pdo = Database::pdo();
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $check = $pdo->prepare('SELECT 1 FROM enquiries WHERE ref = ?');
        do {
            $ref = 'ENQ-';
            for ($i = 0; $i < 6; $i++) {
                $ref .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $check->execute([$ref]);
        } while ($check->fetchColumn());

        $pdo->prepare(
            'INSERT INTO enquiries (ref, name, phone, email, topic, preferred, district, message, ip_hash)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        )->execute([
            $ref, $d['name'], $d['phone'], $d['email'] ?: null, $d['topic'], $d['preferred'],
            $d['district'] ?: null, $d['message'], Security::ipHash(),
        ]);
        $stmt = $pdo->prepare('SELECT * FROM enquiries WHERE id = ?');
        $stmt->execute([(int) $pdo->lastInsertId()]);
        return $stmt->fetch();
    }

    public const STATUSES = ['new' => 'New', 'replied' => 'Replied', 'closed' => 'Closed'];

    public static function find(int $id): ?array
    {
        $stmt = Database::pdo()->prepare('SELECT * FROM enquiries WHERE id = ?');
        $stmt->execute([$id]);
        return $stmt->fetch() ?: null;
    }

    public static function list(string $status = '', int $limit = 200): array
    {
        if (isset(self::STATUSES[$status])) {
            $stmt = Database::pdo()->prepare('SELECT * FROM enquiries WHERE status = ? ORDER BY created_at DESC LIMIT ' . (int) $limit);
            $stmt->execute([$status]);
        } else {
            $stmt = Database::pdo()->query('SELECT * FROM enquiries ORDER BY created_at DESC LIMIT ' . (int) $limit);
        }
        return $stmt->fetchAll();
    }

    public static function delete(int $id): void
    {
        Database::pdo()->prepare('DELETE FROM enquiries WHERE id = ?')->execute([$id]);
    }

    public static function countNew(): int
    {
        return (int) Database::pdo()->query("SELECT COUNT(*) FROM enquiries WHERE status = 'new'")->fetchColumn();
    }

    public static function update(int $id, string $status, string $notes): void
    {
        if (!isset(self::STATUSES[$status])) {
            throw new InvalidArgumentException('Unknown status');
        }
        Database::pdo()->prepare('UPDATE enquiries SET status = ?, admin_notes = ? WHERE id = ?')
            ->execute([$status, mb_substr($notes, 0, 2000) ?: null, $id]);
    }
}

<?php
declare(strict_types=1);

/** Booking emails to the owner and (when they gave an email) the customer. */
final class Notify
{
    /** @param string $event created|rescheduled|cancelled_by_customer|confirmed|declined|cancelled_by_owner */
    public static function booking(string $event, array $b): void
    {
        $prevLang = Lang::force('en');   // emails are always in English
        try {
            $ownerEvents = ['created' => 'New booking request', 'rescheduled' => 'Booking moved by customer', 'cancelled_by_customer' => 'Booking cancelled by customer'];
            if (isset($ownerEvents[$event])) {
                self::toOwner($ownerEvents[$event], $event, $b);
            }
            if (!empty($b['customer_email'])) {
                self::toCustomer($event, $b);
            }
        } catch (Throwable $e) {
            // Email problems must never break a booking. They are logged instead.
            error_log('Notification failed for ' . $b['ref'] . ': ' . $e->getMessage());
        } finally {
            Lang::force($prevLang);
        }
    }

    /** Contact form: alert to the owner, plus a receipt to the sender if they gave an email. */
    public static function enquiry(array $q): void
    {
        $prevLang = Lang::force('en');   // emails are always in English
        try {
            $data = [
                'q'     => $q,
                'topic' => Enquiry::TOPICS[$q['topic']] ?? $q['topic'],
                'pref'  => Enquiry::PREFERRED[$q['preferred']] ?? $q['preferred'],
                'waUrl' => $q['phone'] ? 'https://wa.me/' . ltrim($q['phone'], '+') . '?text=' . rawurlencode('Hi ' . explode(' ', $q['name'])[0] . ', thank you for contacting N One Creations.') : null,
            ];
            $to = (string) env('MAIL_TO', site('contact.email'));
            $subject = sprintf('New message: %s from %s (%s)', $data['topic'], $q['name'], $q['ref']);
            Mailer::send($to, $subject, self::render('enquiry-owner', $data), self::text('enquiry-owner', $data), $q['email'] ?: null);
            if (!empty($q['email'])) {
                Mailer::send($q['email'], 'We received your message (' . $q['ref'] . ') | ' . site('name'),
                    self::render('enquiry-customer', $data), self::text('enquiry-customer', $data), site('contact.email'));
            }
        } catch (Throwable $e) {
            error_log('Enquiry notification failed for ' . $q['ref'] . ': ' . $e->getMessage());
        } finally {
            Lang::force($prevLang);
        }
    }

    private static function toOwner(string $title, string $event, array $b): void
    {
        $to = (string) env('MAIL_TO', site('contact.email'));
        $data = [
            'title'     => $title,
            'b'         => $b,
            'event'     => $event,
            'ownerUrl'  => base_url('admin/bookings/' . $b['id']),
            'listUrl'   => base_url('admin'),
            'waUrl'     => 'https://wa.me/' . ltrim($b['customer_phone'], '+'),
        ];
        $subject = sprintf('%s%s: %s, %s (%s)', !empty($b['short_notice']) ? 'SHORT NOTICE: ' : '', $title, date('D j M', strtotime($b['booking_date'])), $b['customer_name'], $b['ref']);
        Mailer::send($to, $subject, self::render('owner', $data), self::text('owner', $data), $b['customer_email'] ?: null);
    }

    private static function toCustomer(string $event, array $b): void
    {
        $subjects = [
            'created'               => 'We received your booking request',
            'rescheduled'           => 'Your new booking date is awaiting confirmation',
            'cancelled_by_customer' => 'Your booking has been cancelled',
            'confirmed'             => 'Your booking is confirmed',
            'declined'              => 'We could not accept your booking',
            'cancelled_by_owner'    => 'Your booking has been cancelled',
            'moved_by_owner'        => 'Your booking date has changed',
        ];
        $data = [
            'event'     => $event,
            'b'         => $b,
            'manageUrl' => base_url(Booking::managePath($b)),
        ];
        $subject = $subjects[$event] . ' (' . $b['ref'] . ') | ' . site('name');
        Mailer::send($b['customer_email'], $subject, self::render('customer', $data), self::text('customer', $data), site('contact.email'));
    }

    private static function render(string $name, array $data): string
    {
        extract($data, EXTR_SKIP);
        ob_start();
        require APP_ROOT . '/templates/emails/' . $name . '.php';
        $body = ob_get_clean();
        ob_start();
        require APP_ROOT . '/templates/emails/layout.php';
        return ob_get_clean();
    }

    private static function text(string $name, array $data): string
    {
        $html = self::render($name, $data);
        $html = preg_replace('#<a [^>]*href="([^"]+)"[^>]*>(.*?)</a>#s', '$2 ($1)', $html);
        $html = preg_replace('#<(br|/p|/tr|/h1|/h2|/li)[^>]*>#i', "\n", $html);
        $text = html_entity_decode(strip_tags($html), ENT_QUOTES, 'UTF-8');
        return trim(preg_replace("/\n\s*\n\s*\n+/", "\n\n", preg_replace('/[ \t]+/', ' ', $text)));
    }
}

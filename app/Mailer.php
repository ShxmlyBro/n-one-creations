<?php
declare(strict_types=1);

use PHPMailer\PHPMailer\PHPMailer;

/**
 * Sends email through SMTP (Gmail App Password). When MAIL_PASS is empty
 * (local development) emails are saved to storage/mail/ instead, so you can
 * open and read them without sending anything.
 */
final class Mailer
{
    public static function send(string $to, string $subject, string $html, string $text, ?string $replyTo = null): bool
    {
        if (env('MAIL_PASS', '') === '') {
            return self::saveToDisk($to, $subject, $html, $text);
        }

        require_once APP_ROOT . '/lib/PHPMailer/Exception.php';
        require_once APP_ROOT . '/lib/PHPMailer/PHPMailer.php';
        require_once APP_ROOT . '/lib/PHPMailer/SMTP.php';

        $mail = new PHPMailer(true);
        try {
            $mail->isSMTP();
            $mail->Host       = (string) env('MAIL_HOST', 'smtp.gmail.com');
            $mail->Port       = (int) env('MAIL_PORT', '587');
            $mail->SMTPAuth   = true;
            $mail->Username   = (string) env('MAIL_USER', '');
            $mail->Password   = (string) env('MAIL_PASS', '');
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
            $mail->CharSet    = 'UTF-8';
            $mail->Timeout    = 15;
            $mail->setFrom((string) env('MAIL_USER', ''), site('name'));
            $mail->addAddress($to);
            if ($replyTo) {
                $mail->addReplyTo($replyTo);
            }
            $mail->Subject = $subject;
            $mail->isHTML(true);
            $mail->Body    = $html;
            $mail->AltBody = $text;
            $mail->send();
            return true;
        } catch (Throwable $e) {
            error_log('Mail to ' . $to . ' failed: ' . $mail->ErrorInfo);
            return false;
        }
    }

    private static function saveToDisk(string $to, string $subject, string $html, string $text): bool
    {
        $dir = APP_ROOT . '/storage/mail';
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }
        $name = date('Ymd-His') . '-' . substr(bin2hex(random_bytes(3)), 0, 6) . '-' . preg_replace('/[^a-z0-9]+/i', '-', $to);
        file_put_contents("$dir/$name.html", "<!-- To: $to | Subject: " . htmlspecialchars($subject) . " -->\n" . $html);
        file_put_contents("$dir/$name.txt", "To: $to\nSubject: $subject\n\n$text");
        return true;
    }
}

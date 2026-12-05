<?php
declare(strict_types=1);

/** @var Router $router */

$contactData = function (array $old = [], array $errors = [], ?string $formError = null, bool $sent = false): array {
    return [
        'title'       => t('Contact Us') . ' | ' . site('name'),
        'description' => t('Contact N One Creations for wall printing anywhere in Sri Lanka. WhatsApp, call, email or send us a message.'),
        'canonical'   => '/contact',
        'old'         => $old + ['preferred' => 'whatsapp', 'topic' => (string) ($_GET['topic'] ?? '')],
        'errors'      => $errors,
        'formError'   => $formError,
        'sent'        => $sent,
        'csrf'        => Security::csrfToken(),
        'ts'          => Security::formTimestamp(),
        'hideMobileBar' => true,
    ];
};

$router->get('/contact', function () use ($contactData): void {
    try {
        $sent = Security::flash('contact') === 'sent';
        render('pages/contact', $contactData([], [], null, $sent));
    } catch (Throwable $e) {
        error_log('Contact page error: ' . $e->getMessage());
        http_response_code(503);
        render('pages/booking-error', [
            'title' => t('Contact'), 'noindex' => true,
            'heading' => 'The contact form is temporarily unavailable',
            'text' => 'Please WhatsApp or call us instead, and we will be happy to help.',
        ]);
    }
});

$router->post('/contact', function () use ($contactData, $spamCheck): void {
    header('X-Robots-Tag: noindex');
    try {
        if ($msg = $spamCheck($_POST)) {
            http_response_code(422);
            render('pages/contact', $contactData($_POST, [], $msg));
            return;
        }
        if (!Security::rateLimit('contact', 5, 3600)) {
            http_response_code(429);
            render('pages/contact', $contactData($_POST, [], t('Too many messages from your connection. Please WhatsApp or call us instead.')));
            return;
        }
        [$data, $errors] = Enquiry::validate($_POST);
        if ($errors) {
            http_response_code(422);
            render('pages/contact', $contactData($_POST, $errors, t('Please check the highlighted fields.')));
            return;
        }
        $enquiry = Enquiry::create($data);
        Notify::enquiry($enquiry);
        Security::flash('contact', 'sent');
        redirect('/contact#message');
    } catch (Throwable $e) {
        error_log('Contact form error: ' . $e->getMessage());
        http_response_code(503);
        render('pages/booking-error', [
            'title' => t('Message not sent'), 'noindex' => true,
            'heading' => 'Sorry, your message could not be sent',
            'text' => 'Something went wrong on our side. Please WhatsApp or call us instead, and we will be happy to help.',
        ]);
    }
});

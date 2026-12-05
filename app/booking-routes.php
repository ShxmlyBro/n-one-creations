<?php
declare(strict_types=1);

/** @var Router $router */

/* ---------- Shared helpers for these routes ---------- */

$bookingFormData = function (array $old = [], array $errors = [], ?string $formError = null): array {
    return [
        'title'       => t('Book a Date') . ' | ' . site('name'),
        'description' => t('Choose a date for your wall printing. We come to you anywhere in Sri Lanka.'),
        'canonical'   => '/book',
        'old'         => $old,
        'errors'      => $errors,
        'formError'   => $formError,
        'csrf'        => Security::csrfToken(),
        'ts'          => Security::formTimestamp(),
        'slots'       => Availability::slots(),
        'minDate'     => Availability::minDate(),
        'maxDate'     => Availability::maxDate(),
        'noticeBefore'=> Availability::shortNoticeUntil(),
        'hideMobileBar' => true,
    ];
};

/** Checks CSRF, honeypot and timing. Returns an error message or null. */
$spamCheck = function (array $post): ?string {
    if (!Security::csrfValid($post['csrf'] ?? null)) {
        return t('Your session expired. Please check your details and submit again.');
    }
    if (!empty($post['website'])) {          // honeypot: hidden field only bots fill in
        return t('Something went wrong. Please try again.');
    }
    if (!Security::formTimestampValid($post['ts'] ?? null)) {
        return t('Please take a moment to check your details, then submit again.');
    }
    return null;
};

$serviceUnavailable = function (Throwable $e): void {
    error_log('Booking error: ' . $e->getMessage());
    http_response_code(503);
    render('pages/booking-error', ['title' => t('Booking temporarily unavailable'), 'noindex' => true]);
};

$customerBooking = function (array $p): ?array {
    $b = Booking::findForCustomer($p['ref'], $p['sig']);
    if (!$b) {
        http_response_code(404);
        render('pages/404', ['title' => t('Booking not found'), 'noindex' => true]);
    }
    return $b;
};

/* ---------- Customer: new booking ---------- */

$router->get('/book', function () use ($bookingFormData, $serviceUnavailable): void {
    try {
        $old = ['area' => preg_match('/^\d{1,5}(\.\d{1,2})?$/', (string) ($_GET['area'] ?? '')) ? $_GET['area'] : ''];
        render('pages/book', $bookingFormData($old));
    } catch (Throwable $e) {
        $serviceUnavailable($e);
    }
});

$router->post('/book', function () use ($bookingFormData, $spamCheck, $serviceUnavailable): void {
    try {
        header('X-Robots-Tag: noindex');
        if ($msg = $spamCheck($_POST)) {
            http_response_code(422);
            render('pages/book', $bookingFormData($_POST, [], $msg));
            return;
        }
        if (!Security::rateLimit('book', (int) site('booking.rate_limit_per_hour'), 3600)) {
            http_response_code(429);
            render('pages/book', $bookingFormData($_POST, [], t('Too many booking attempts from your connection. Please WhatsApp us instead, or try again in an hour.')));
            return;
        }
        [$data, $errors] = Booking::validate($_POST);
        if (!$errors && Availability::dayStatus($data['date']) !== 'available') {
            $errors['date'] = t('That date is not available. Please choose another day.');
        }
        if ($errors) {
            http_response_code(422);
            render('pages/book', $bookingFormData($_POST, $errors, t('Please check the highlighted fields.')));
            return;
        }
        try {
            $booking = Booking::create($data);
        } catch (BookingUnavailable $e) {
            http_response_code(409);
            render('pages/book', $bookingFormData($_POST, ['date' => $e->getMessage()], $e->getMessage()));
            return;
        }
        Notify::booking('created', $booking);
        Security::flash('booking', 'created');
        redirect(Booking::managePath($booking));
    } catch (Throwable $e) {
        $serviceUnavailable($e);
    }
});

/* ---------- Availability API (used by the calendar) ---------- */

$router->get('/api/availability', function (): void {
    try {
        $month = (string) ($_GET['month'] ?? '');
        if (!preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', $month)) {
            json_response(['error' => 'month must look like 2026-12'], 400);
            return;
        }
        if (!Security::rateLimit('api', 300, 600)) {
            json_response(['error' => 'Too many requests'], 429);
            return;
        }
        // When a customer reschedules, their own booking must not block their current day
        $ignore = null;
        if (!empty($_GET['ref']) && !empty($_GET['sig'])) {
            $b = Booking::findForCustomer((string) $_GET['ref'], (string) $_GET['sig']);
            $ignore = $b ? (int) $b['id'] : null;
        }
        $first = new DateTimeImmutable($month . '-01');
        json_response([
            'month' => $month,
            'min'   => Availability::minDate(),
            'notice_before' => Availability::shortNoticeUntil(),
            'max'   => Availability::maxDate(),
            'slots' => Availability::slots(),
            'days'  => Availability::range($first->format('Y-m-d'), $first->format('Y-m-t'), $ignore),
        ]);
    } catch (Throwable $e) {
        error_log('Availability error: ' . $e->getMessage());
        json_response(['error' => 'Availability is temporarily unavailable'], 503);
    }
});

/* ---------- Customer: view, cancel, reschedule ---------- */

$router->get('/booking/{ref}/{sig}', function (array $p) use ($customerBooking): void {
    header('X-Robots-Tag: noindex');
    if (!$b = $customerBooking($p)) {
        return;
    }
    render('pages/booking-manage', [
        'title'   => t('Your booking {ref}', ['ref' => $b['ref']]) . ' | ' . site('name'),
        'noindex' => true,
        'b'       => $b,
        'flash'   => Security::flash('booking'),
        'csrf'    => Security::csrfToken(),
        'path'    => Booking::managePath($b),
        'canChange' => Booking::customerCanChange($b),
    ]);
});

$router->post('/booking/{ref}/{sig}/cancel', function (array $p) use ($customerBooking): void {
    header('X-Robots-Tag: noindex');
    if (!$b = $customerBooking($p)) {
        return;
    }
    if (!Security::csrfValid($_POST['csrf'] ?? null) || !Security::rateLimit('manage', 30, 3600)) {
        Security::flash('booking', 'error:' . t('Your session expired. Please try again.'));
        redirect(Booking::managePath($b));
        return;
    }
    try {
        $b = Booking::cancelByCustomer($b);
        Notify::booking('cancelled_by_customer', $b);
        Security::flash('booking', 'cancelled');
    } catch (BookingUnavailable $e) {
        Security::flash('booking', 'error:' . $e->getMessage());
    }
    redirect(Booking::managePath($b));
});

$router->get('/booking/{ref}/{sig}/reschedule', function (array $p) use ($customerBooking): void {
    header('X-Robots-Tag: noindex');
    if (!$b = $customerBooking($p)) {
        return;
    }
    if (!Booking::customerCanChange($b)) {
        redirect(Booking::managePath($b));
        return;
    }
    render('pages/booking-reschedule', [
        'title' => t('Change your date') . ' | ' . site('name'), 'noindex' => true, 'b' => $b, 'hideMobileBar' => true,
        'csrf' => Security::csrfToken(), 'ts' => Security::formTimestamp(), 'slots' => Availability::slots(),
        'minDate' => Availability::minDate(), 'maxDate' => Availability::maxDate(), 'noticeBefore' => Availability::shortNoticeUntil(),
        'path' => Booking::managePath($b), 'old' => [], 'errors' => [],
    ]);
});

$router->post('/booking/{ref}/{sig}/reschedule', function (array $p) use ($customerBooking, $spamCheck): void {
    header('X-Robots-Tag: noindex');
    if (!$b = $customerBooking($p)) {
        return;
    }
    $view = fn (array $errors, string $msg) => render('pages/booking-reschedule', [
        'title' => t('Change your date') . ' | ' . site('name'), 'noindex' => true, 'b' => $b, 'hideMobileBar' => true,
        'csrf' => Security::csrfToken(), 'ts' => Security::formTimestamp(), 'slots' => Availability::slots(),
        'minDate' => Availability::minDate(), 'maxDate' => Availability::maxDate(), 'noticeBefore' => Availability::shortNoticeUntil(),
        'path' => Booking::managePath($b), 'old' => $_POST, 'errors' => $errors, 'formError' => $msg,
    ]);
    if (($msg = $spamCheck($_POST)) || !Security::rateLimit('manage', 30, 3600)) {
        http_response_code(422);
        $view([], $msg ?: t('Too many attempts. Please try again later.'));
        return;
    }
    [$data, $errors] = Booking::validate($_POST, false);
    if (!$errors && $data['date'] === $b['booking_date'] && $data['time'] . ':00' === $b['start_time']) {
        $errors['date'] = t('That is your current date and time. Choose a different one.');
    }
    if (!$errors && Availability::dayStatus($data['date'], (int) $b['id']) !== 'available') {
        $errors['date'] = t('That date is not available. Please choose another day.');
    }
    if ($errors) {
        http_response_code(422);
        $view($errors, t('Please choose an available date and time.'));
        return;
    }
    try {
        $b = Booking::reschedule($b, $data['date'], $data['time']);
    } catch (BookingUnavailable $e) {
        http_response_code(409);
        $view(['date' => $e->getMessage()], $e->getMessage());
        return;
    }
    Notify::booking('rescheduled', $b);
    Security::flash('booking', 'rescheduled');
    redirect(Booking::managePath($b));
});

/* ---------- Old owner links (stage 2 emails) now go to the admin panel ---------- */

$router->get('/owner/booking/{ref}/{sig}', function (array $p): void {
    $b = Booking::findByRef($p['ref']);
    redirect($b ? '/admin/bookings/' . $b['id'] : '/admin', 302);
});
$router->get('/owner/upcoming/{sig}', function (): void {
    redirect('/admin', 302);
});

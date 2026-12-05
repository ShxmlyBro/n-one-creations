<?php
declare(strict_types=1);

/**
 * Admin panel: /admin
 * Every page requires login (Auth). Every form POST requires a CSRF token.
 * @var Router $router
 */

/** Wraps a handler so it only runs for a logged-in admin. */
$adminOnly = function (callable $fn): callable {
    return function (array $p = []) use ($fn): void {
        header('X-Robots-Tag: noindex, nofollow');
        header('Cache-Control: no-store');
        header('Referrer-Policy: no-referrer');
        try {
            $user = Auth::user();
        } catch (Throwable $e) {
            error_log('Admin auth error: ' . $e->getMessage());
            http_response_code(503);
            echo 'The admin panel cannot reach the database right now. Please try again shortly.';
            return;
        }
        $path = (string) parse_url($_SERVER['REQUEST_URI'] ?? '/admin', PHP_URL_PATH);
        if (!$user) {
            redirect('/admin/login?next=' . rawurlencode($path));
            return;
        }
        if ($user['must_change_password'] && $path !== '/admin/account' && $path !== '/admin/logout') {
            Security::flash('admin', 'error:Please choose a new password before continuing.');
            redirect('/admin/account');
            return;
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && !Security::csrfValid($_POST['csrf'] ?? null)) {
            Security::flash('admin', 'error:Your session expired. Please try again.');
            redirect($path);
            return;
        }
        $fn($p, $user);
    };
};

/** Renders an admin page inside the admin layout. */
$view = function (string $template, array $data, array $user): void {
    $flash = Security::flash('admin');
    [$kind, $text] = $flash ? explode(':', $flash, 2) : [null, null];
    render('admin/' . $template, $data + [
        'user'         => $user,
        'csrf'         => Security::csrfToken(),
        'flashKind'    => $kind,
        'flashText'    => $text,
        'pendingCount' => Booking::countPending(),
        'newEnquiries' => Enquiry::countNew(),
        'noindex'      => true,
    ], 'admin/layout');
};

$flash = fn (string $kind, string $text) => Security::flash('admin', $kind . ':' . $text);

/* ---------- Login / logout ---------- */

$router->get('/admin/login', function (): void {
    header('X-Robots-Tag: noindex, nofollow');
    if (Auth::user()) {
        redirect('/admin');
        return;
    }
    render('admin/login', ['title' => 'Admin login', 'noindex' => true, 'csrf' => Security::csrfToken(), 'error' => null, 'email' => ''], null);
});

$router->post('/admin/login', function (): void {
    header('X-Robots-Tag: noindex, nofollow');
    $email = mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 160);
    $error = !Security::csrfValid($_POST['csrf'] ?? null)
        ? 'Your session expired. Please try again.'
        : Auth::attempt($email, (string) ($_POST['password'] ?? ''));
    if ($error) {
        http_response_code(422);
        render('admin/login', ['title' => 'Admin login', 'noindex' => true, 'csrf' => Security::csrfToken(), 'error' => $error, 'email' => $email], null);
        return;
    }
    $next = (string) ($_GET['next'] ?? '/admin');
    redirect(preg_match('#^/admin(/[a-z0-9/-]*)?$#', $next) ? $next : '/admin');
});

$router->post('/admin/logout', $adminOnly(function (): void {
    Auth::logout();
    redirect('/admin/login');
}));

/* ---------- Dashboard ---------- */

$router->get('/admin', $adminOnly(function (array $p, array $user) use ($view): void {
    $today = Availability::today();
    $view('dashboard', [
        'title'     => 'Dashboard',
        'pending'   => Booking::search('pending', '', 20),
        'next'      => Booking::inRange($today->format('Y-m-d'), $today->modify('+14 days')->format('Y-m-d')),
        'enquiries' => array_slice(Enquiry::list('new'), 0, 5),
    ], $user);
}));

/* ---------- Bookings ---------- */

$router->get('/admin/bookings', $adminOnly(function (array $p, array $user) use ($view): void {
    $tab = in_array($_GET['view'] ?? '', ['pending', 'past', 'all'], true) ? $_GET['view'] : 'upcoming';
    $q = mb_substr(trim((string) ($_GET['q'] ?? '')), 0, 60);
    $view('bookings', ['title' => 'Bookings', 'tab' => $tab, 'q' => $q, 'bookings' => Booking::search($tab, $q)], $user);
}));

$newBookingForm = function (array $user, array $old = [], array $errors = [], ?string $formError = null) use ($view): void {
    $view('booking-new', [
        'title' => 'Add a booking', 'old' => $old + ['status' => 'confirmed'], 'errors' => $errors, 'formError' => $formError,
        'slots' => Availability::slots(),
    ], $user);
};

$router->get('/admin/bookings/new', $adminOnly(function (array $p, array $user) use ($newBookingForm): void {
    $newBookingForm($user, ['date' => (string) ($_GET['date'] ?? '')]);
}));

$router->post('/admin/bookings/new', $adminOnly(function (array $p, array $user) use ($newBookingForm, $flash): void {
    [$data, $errors] = Booking::validate($_POST);
    $status = ($_POST['status'] ?? '') === 'pending' ? 'pending' : 'confirmed';
    $transport = parse_rupees($_POST['transport'] ?? '', $errors, 'transport');
    if (!isset($errors['date']) && $data['date'] < Availability::today()->format('Y-m-d')) {
        $errors['date'] = 'That date is in the past.';
    }
    if ($errors) {
        http_response_code(422);
        $newBookingForm($user, $_POST, $errors, 'Please check the highlighted fields.');
        return;
    }
    try {
        $b = Booking::createByAdmin($data, $status, $transport, (int) $user['id']);
    } catch (BookingUnavailable $e) {
        http_response_code(409);
        $newBookingForm($user, $_POST, ['date' => $e->getMessage()], $e->getMessage());
        return;
    }
    if (!empty($_POST['notify']) && $b['customer_email'] && $status === 'confirmed') {
        Notify::booking('confirmed', $b);
    }
    $flash('ok', 'Booking ' . $b['ref'] . ' added.');
    redirect('/admin/bookings/' . $b['id']);
}));

$router->get('/admin/bookings/{id}', $adminOnly(function (array $p, array $user) use ($view): void {
    $b = ctype_digit($p['id']) ? Booking::find((int) $p['id']) : null;
    if (!$b) {
        http_response_code(404);
        $view('not-found', ['title' => 'Not found'], $user);
        return;
    }
    $view('booking', [
        'title' => 'Booking ' . $b['ref'], 'b' => $b, 'events' => Booking::events((int) $b['id']),
        'slots' => Availability::slots(), 'managePath' => Booking::managePath($b),
    ], $user);
}));

$router->post('/admin/bookings/{id}', $adminOnly(function (array $p, array $user) use ($flash): void {
    $b = ctype_digit($p['id']) ? Booking::find((int) $p['id']) : null;
    if (!$b) {
        redirect('/admin/bookings');
        return;
    }
    $back = '/admin/bookings/' . $b['id'];
    $action = (string) ($_POST['action'] ?? 'save');
    $adminId = (int) $user['id'];
    try {
        if ($action === 'move') {
            [$data, $errors] = Booking::validate($_POST, false);
            if ($errors) {
                $flash('error', reset($errors));
            } else {
                $b = Booking::moveByAdmin($b, $data['date'], $data['time'], $adminId);
                $sent = !empty($_POST['notify']) && $b['customer_email'] && in_array($b['status'], Booking::ACTIVE, true);
                if ($sent) {
                    Notify::booking('moved_by_owner', $b);
                }
                $flash('ok', 'Booking moved to ' . date_label($b['booking_date'], 'D j M Y') . ' at ' . time_label($b['start_time']) . '.' . ($sent ? ' The customer has been emailed.' : ''));
            }
            redirect($back);
            return;
        }

        if ($action === 'delete') {
            Booking::deletePermanently($b);
            $flash('ok', 'Booking ' . $b['ref'] . ' and its history were permanently deleted.');
            redirect('/admin/bookings?view=all');
            return;
        }

        if ($action === 'resend') {
            if ($b['status'] === 'confirmed' && $b['customer_email']) {
                Notify::booking('confirmed', $b);
                $flash('ok', 'Confirmation email sent again to ' . $b['customer_email'] . '.');
            } else {
                $flash('error', 'Only confirmed bookings with an email address can be re-sent.');
            }
            redirect($back);
            return;
        }

        // Every other action first saves the transport amount and notes on the form
        $errors = [];
        $transport = parse_rupees($_POST['transport'] ?? '', $errors, 'transport');
        if ($errors) {
            $flash('error', $errors['transport']);
            redirect($back);
            return;
        }
        $notes = mb_substr(trim((string) ($_POST['admin_notes'] ?? '')), 0, 2000);
        $b = Booking::updateAdminFields($b, $transport, $notes, $adminId);

        if ($action === 'save') {
            $flash('ok', 'Saved.');
            redirect($back);
            return;
        }
        if (!in_array($action, ['confirm', 'decline', 'cancel', 'complete', 'reopen'], true)) {
            throw new InvalidArgumentException('Unknown action');
        }
        $message = mb_substr(trim((string) ($_POST['message'] ?? '')), 0, 500);
        $b = Booking::decide($b, $action, $message, $adminId);
        $event = ['confirm' => 'confirmed', 'decline' => 'declined', 'cancel' => 'cancelled_by_owner'][$action] ?? null;
        $emailed = $event && $b['customer_email'];
        if ($emailed) {
            Notify::booking($event, $b);
        }
        $text = 'Booking ' . strtolower(Booking::STATUS_LABELS[$b['status']]) . '.';
        if ($emailed) {
            $text .= ' The customer has been emailed.';
        } elseif ($event) {
            $text .= ' No email on file, so please let them know on WhatsApp.';
        }
        if ($action === 'confirm' && $b['transport_lkr'] === null) {
            $text .= ' Note: no transport amount was entered.';
        }
        $flash('ok', $text);
    } catch (BookingUnavailable $e) {
        $flash('error', $e->getMessage());
    }
    redirect($back);
}));

/* ---------- Calendar and blocked dates ---------- */

$router->get('/admin/calendar', $adminOnly(function (array $p, array $user) use ($view): void {
    $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) ($_GET['month'] ?? '')) ? $_GET['month'] : Availability::today()->format('Y-m');
    $first = new DateTimeImmutable($month . '-01');
    $from = $first->format('Y-m-d');
    $to = $first->format('Y-m-t');
    $byDay = [];
    foreach (Booking::inRange($from, $to) as $b) {
        $byDay[$b['booking_date']][] = $b;
    }
    $stmt = Database::pdo()->prepare('SELECT day, reason FROM blocked_dates WHERE day BETWEEN ? AND ? ORDER BY day');
    $stmt->execute([$from, $to]);
    $blocked = $stmt->fetchAll(PDO::FETCH_KEY_PAIR);
    $upcomingBlocked = Database::pdo()->prepare('SELECT day, reason FROM blocked_dates WHERE day >= ? ORDER BY day LIMIT 60');
    $upcomingBlocked->execute([Availability::today()->format('Y-m-d')]);
    $view('calendar', [
        'title' => 'Calendar', 'first' => $first, 'byDay' => $byDay, 'blocked' => $blocked,
        'upcomingBlocked' => $upcomingBlocked->fetchAll(PDO::FETCH_KEY_PAIR),
        'openDays' => site('booking.open_weekdays'),
    ], $user);
}));

$router->post('/admin/calendar/block', $adminOnly(function (array $p, array $user) use ($flash): void {
    $from = (string) ($_POST['from'] ?? '');
    $to = (string) ($_POST['to'] ?? '') ?: $from;
    $reason = mb_substr(trim((string) ($_POST['reason'] ?? '')), 0, 120);
    $month = substr($from, 0, 7);
    if (!Availability::isValidDateString($from) || !Availability::isValidDateString($to) || $to < $from) {
        $flash('error', 'Choose a valid start and end date.');
    } elseif ((new DateTime($from))->diff(new DateTime($to))->days > 366) {
        $flash('error', 'You can block up to one year at a time.');
    } else {
        $stmt = Database::pdo()->prepare('INSERT INTO blocked_dates (day, reason) VALUES (?, ?) ON DUPLICATE KEY UPDATE reason = VALUES(reason)');
        $n = 0;
        for ($d = new DateTime($from); $d->format('Y-m-d') <= $to; $d->modify('+1 day')) {
            $stmt->execute([$d->format('Y-m-d'), $reason ?: null]);
            $n++;
        }
        $busy = Database::pdo()->prepare("SELECT COUNT(*) FROM bookings WHERE booking_date BETWEEN ? AND ? AND status IN ('pending','confirmed')");
        $busy->execute([$from, $to]);
        $clash = (int) $busy->fetchColumn();
        $flash('ok', "Blocked $n day" . ($n === 1 ? '' : 's') . '.' . ($clash ? " Note: $clash existing booking(s) on these days were NOT cancelled." : ''));
    }
    redirect('/admin/calendar' . ($month ? '?month=' . rawurlencode($month) : ''));
}));

$router->post('/admin/calendar/unblock', $adminOnly(function (array $p, array $user) use ($flash): void {
    $day = (string) ($_POST['day'] ?? '');
    if (Availability::isValidDateString($day)) {
        Database::pdo()->prepare('DELETE FROM blocked_dates WHERE day = ?')->execute([$day]);
        $flash('ok', date_label($day, 'D j M Y') . ' is open for bookings again.');
    }
    redirect('/admin/calendar?month=' . rawurlencode(substr($day, 0, 7)));
}));

/* ---------- Enquiries ---------- */

$router->get('/admin/enquiries', $adminOnly(function (array $p, array $user) use ($view): void {
    $status = (string) ($_GET['status'] ?? 'new');
    $status = isset(Enquiry::STATUSES[$status]) || $status === 'all' ? $status : 'new';
    $view('enquiries', ['title' => 'Messages', 'status' => $status, 'enquiries' => Enquiry::list($status === 'all' ? '' : $status)], $user);
}));

$router->get('/admin/enquiries/{id}', $adminOnly(function (array $p, array $user) use ($view): void {
    $q = ctype_digit($p['id']) ? Enquiry::find((int) $p['id']) : null;
    if (!$q) {
        http_response_code(404);
        $view('not-found', ['title' => 'Not found'], $user);
        return;
    }
    $view('enquiry', ['title' => 'Message ' . $q['ref'], 'q' => $q], $user);
}));

$router->post('/admin/enquiries/{id}', $adminOnly(function (array $p, array $user) use ($flash): void {
    $q = ctype_digit($p['id']) ? Enquiry::find((int) $p['id']) : null;
    if ($q && ($_POST['action'] ?? '') === 'delete') {
        Enquiry::delete((int) $q['id']);
        $flash('ok', 'Message ' . $q['ref'] . ' was permanently deleted.');
        redirect('/admin/enquiries?status=all');
        return;
    }
    if ($q) {
        Enquiry::update((int) $q['id'], (string) ($_POST['status'] ?? 'new'), trim((string) ($_POST['admin_notes'] ?? '')));
        $flash('ok', 'Saved.');
    }
    redirect('/admin/enquiries/' . (int) $p['id']);
}));

/* ---------- Settings ---------- */

$router->get('/admin/settings', $adminOnly(function (array $p, array $user) use ($view): void {
    $view('settings', ['title' => 'Settings', 'errors' => [], 'old' => null], $user);
}));

$router->post('/admin/settings', $adminOnly(function (array $p, array $user) use ($view, $flash): void {
    [$values, $errors] = Settings::validate($_POST);
    if ($errors) {
        http_response_code(422);
        Security::flash('admin', 'error:Please check the highlighted fields. Nothing was saved.');
        $view('settings', ['title' => 'Settings', 'errors' => $errors, 'old' => $_POST], $user);
        return;
    }
    Settings::save($values, (int) $user['id']);
    $flash('ok', 'Settings saved. The website now uses the new values.');
    redirect('/admin/settings');
}));

/* ---------- Admins ---------- */

$router->get('/admin/admins', $adminOnly(function (array $p, array $user) use ($view): void {
    $view('admins', ['title' => 'Admins', 'admins' => Auth::all(), 'old' => [], 'errors' => []], $user);
}));

$router->post('/admin/admins', $adminOnly(function (array $p, array $user) use ($view, $flash): void {
    $name = preg_replace('/\s+/', ' ', mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 80));
    $email = strtolower(mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 160));
    $password = (string) ($_POST['password'] ?? '');
    $errors = [];
    if (mb_strlen($name) < 2) {
        $errors['name'] = 'Enter a name.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Enter a valid email address.';
    }
    if ($problem = Auth::passwordProblem($password)) {
        $errors['password'] = $problem;
    }
    if (!$errors) {
        try {
            Auth::create($name, $email, $password, true);
            $flash('ok', "$name can now log in with $email and the temporary password you chose. They will be asked to change it.");
            redirect('/admin/admins');
            return;
        } catch (PDOException $e) {
            $errors['email'] = 'An admin with that email already exists.';
        }
    }
    http_response_code(422);
    Security::flash('admin', 'error:Please check the highlighted fields.');
    $view('admins', ['title' => 'Admins', 'admins' => Auth::all(), 'old' => ['name' => $name, 'email' => $email], 'errors' => $errors], $user);
}));

$router->post('/admin/admins/{id}', $adminOnly(function (array $p, array $user) use ($flash): void {
    $id = ctype_digit($p['id']) ? (int) $p['id'] : 0;
    $action = (string) ($_POST['action'] ?? '');
    $pdo = Database::pdo();
    $stmt = $pdo->prepare('SELECT * FROM admins WHERE id = ?');
    $stmt->execute([$id]);
    $target = $stmt->fetch();
    if (!$target) {
        redirect('/admin/admins');
        return;
    }
    if ($action === 'deactivate') {
        if ($id === (int) $user['id']) {
            $flash('error', 'You cannot deactivate your own account.');
        } elseif (Auth::activeCount() <= 1) {
            $flash('error', 'At least one admin must stay active.');
        } else {
            $pdo->prepare('UPDATE admins SET is_active = 0 WHERE id = ?')->execute([$id]);
            $flash('ok', $target['name'] . ' can no longer log in.');
        }
    } elseif ($action === 'activate') {
        $pdo->prepare('UPDATE admins SET is_active = 1 WHERE id = ?')->execute([$id]);
        $flash('ok', $target['name'] . ' can log in again.');
    } elseif ($action === 'reset') {
        $password = (string) ($_POST['password'] ?? '');
        if ($problem = Auth::passwordProblem($password)) {
            $flash('error', 'Temporary password: ' . $problem);
        } else {
            Auth::setPassword($id, $password, $id !== (int) $user['id']);
            $flash('ok', 'Password changed for ' . $target['name'] . ($id !== (int) $user['id'] ? '. They will be asked to choose a new one when they log in.' : '.'));
        }
    }
    redirect('/admin/admins');
}));

/* ---------- My account ---------- */

$router->get('/admin/account', $adminOnly(function (array $p, array $user) use ($view): void {
    $view('account', ['title' => 'My account', 'errors' => []], $user);
}));

$router->post('/admin/account', $adminOnly(function (array $p, array $user) use ($view, $flash): void {
    $errors = [];
    $name = preg_replace('/\s+/', ' ', mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 80));
    $new = (string) ($_POST['new_password'] ?? '');
    if (mb_strlen($name) < 2) {
        $errors['name'] = 'Enter your name.';
    }
    if ($new !== '' || $user['must_change_password']) {
        if (!Auth::verifyPassword((int) $user['id'], (string) ($_POST['current_password'] ?? ''))) {
            $errors['current_password'] = 'Your current password is not correct.';
        } elseif ($problem = Auth::passwordProblem($new)) {
            $errors['new_password'] = $problem;
        } elseif ($new !== (string) ($_POST['confirm_password'] ?? '')) {
            $errors['confirm_password'] = 'The new passwords do not match.';
        } elseif (Auth::verifyPassword((int) $user['id'], $new)) {
            $errors['new_password'] = 'Choose a password different from the current one.';
        }
    }
    if ($errors) {
        http_response_code(422);
        Security::flash('admin', 'error:Please check the highlighted fields.');
        $view('account', ['title' => 'My account', 'errors' => $errors], ['name' => $name] + $user);
        return;
    }
    Database::pdo()->prepare('UPDATE admins SET name = ? WHERE id = ?')->execute([$name, $user['id']]);
    if ($new !== '') {
        Auth::setPassword((int) $user['id'], $new, false);
    }
    $flash('ok', $new !== '' ? 'Your password has been changed.' : 'Saved.');
    redirect($user['must_change_password'] ? '/admin' : '/admin/account');
}));

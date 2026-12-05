<?php
declare(strict_types=1);

/**
 * One-time web installer for hosting without a terminal (e.g. InfinityFree).
 * Only switched on while INSTALL_TOKEN (20+ characters) is set in .env.
 * It runs database updates and creates the first admin. Remove INSTALL_TOKEN when done.
 * @var Router $router
 */

$installToken = static fn (): string => (string) env('INSTALL_TOKEN', '');
$installEnabled = static fn (): bool => strlen((string) env('INSTALL_TOKEN', '')) >= 20;

$installPage = function (array $data = []) use ($installEnabled): void {
    header('X-Robots-Tag: noindex, nofollow');
    header('Cache-Control: no-store');
    Security::startSession();
    $unlocked = !empty($_SESSION['install_ok']);

    $checks = [];
    $dbOk = false;
    $pending = [];
    $admins = null;
    if ($unlocked) {
        $checks[] = ['PHP 8.2 or newer', version_compare(PHP_VERSION, '8.2.0', '>='), 'This server runs PHP ' . PHP_VERSION];
        foreach (['pdo_mysql', 'mbstring', 'openssl'] as $ext) {
            $checks[] = ["PHP extension: $ext", extension_loaded($ext), 'Ask your host to enable it'];
        }
        $checks[] = ['APP_KEY is set', strlen((string) env('APP_KEY', '')) >= 32, 'Add a 64-character APP_KEY to .env'];
        $checks[] = ['APP_DEBUG is off', env('APP_DEBUG', 'false') !== 'true', 'Set APP_DEBUG=false in .env for the live site'];
        $checks[] = ['APP_URL uses https', str_starts_with((string) env('APP_URL', ''), 'https://'), 'Set APP_URL=https://your-site in .env once SSL works'];
        $checks[] = ['storage/logs is writable', is_writable(APP_ROOT . '/storage/logs'), 'Set folder permission to 755 or 775'];
        $checks[] = ['Email is configured', env('MAIL_PASS', '') !== '', 'Add MAIL_PASS (Gmail App Password) to .env'];
        try {
            Database::pdo();
            $dbOk = true;
            $pending = array_map('basename', Migrator::pending());
            $admins = $pending ? null : (int) Database::pdo()->query('SELECT COUNT(*) FROM admins')->fetchColumn();
        } catch (Throwable $e) {
            $data['dbError'] = $e->getMessage();
        }
        $checks[] = ['Database connection', $dbOk, $data['dbError'] ?? ''];
    }

    render('install', $data + [
        'title' => 'Website setup', 'unlocked' => $unlocked, 'checks' => $checks, 'dbOk' => $dbOk,
        'pending' => $pending, 'admins' => $admins, 'csrf' => Security::csrfToken(),
        'flash' => Security::flash('install'), 'errors' => $data['errors'] ?? [], 'old' => $data['old'] ?? [],
    ], null);
};

$router->get('/install', function () use ($installEnabled, $installPage): void {
    if (!$installEnabled()) {
        http_response_code(404);
        render('pages/404', ['title' => 'Page not found', 'noindex' => true]);
        return;
    }
    $installPage();
});

$router->post('/install', function () use ($installEnabled, $installToken, $installPage): void {
    if (!$installEnabled()) {
        http_response_code(404);
        render('pages/404', ['title' => 'Page not found', 'noindex' => true]);
        return;
    }
    Security::startSession();
    if (!Security::csrfValid($_POST['csrf'] ?? null)) {
        Security::flash('install', 'error:Your session expired. Please try again.');
        redirect('/install');
        return;
    }
    $step = (string) ($_POST['step'] ?? '');

    if ($step === 'unlock') {
        // Slow down guessing: each wrong token costs 2 seconds, and 5 wrong tries lock this browser session
        $_SESSION['install_tries'] = (int) ($_SESSION['install_tries'] ?? 0);
        if ($_SESSION['install_tries'] >= 5) {
            Security::flash('install', 'error:Too many wrong attempts. Close your browser and try again later.');
        } elseif (hash_equals($installToken(), (string) ($_POST['token'] ?? ''))) {
            session_regenerate_id(true);
            $_SESSION['install_ok'] = true;
            $_SESSION['install_tries'] = 0;
        } else {
            $_SESSION['install_tries']++;
            sleep(2);
            Security::flash('install', 'error:That setup token is not correct.');
        }
        redirect('/install');
        return;
    }

    if (empty($_SESSION['install_ok'])) {
        redirect('/install');
        return;
    }

    if ($step === 'migrate') {
        try {
            $applied = Migrator::run();
            Security::flash('install', 'ok:' . ($applied ? 'Database updated: ' . implode(', ', $applied) . '.' : 'The database was already up to date.'));
        } catch (Throwable $e) {
            error_log('Install migrate failed: ' . $e->getMessage());
            Security::flash('install', 'error:Database update failed: ' . $e->getMessage());
        }
        redirect('/install');
        return;
    }

    if ($step === 'admin') {
        if ((int) Database::pdo()->query('SELECT COUNT(*) FROM admins')->fetchColumn() > 0) {
            Security::flash('install', 'error:An admin already exists. Add more admins from the admin panel.');
            redirect('/install');
            return;
        }
        $name = preg_replace('/\s+/', ' ', mb_substr(trim((string) ($_POST['name'] ?? '')), 0, 80));
        $email = strtolower(mb_substr(trim((string) ($_POST['email'] ?? '')), 0, 160));
        $password = (string) ($_POST['password'] ?? '');
        $errors = [];
        if (mb_strlen($name) < 2) {
            $errors['name'] = 'Enter your name.';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors['email'] = 'Enter a valid email address.';
        }
        if ($problem = Auth::passwordProblem($password)) {
            $errors['password'] = $problem;
        } elseif ($password !== (string) ($_POST['password_confirm'] ?? '')) {
            $errors['password_confirm'] = 'The passwords do not match.';
        }
        if ($errors) {
            http_response_code(422);
            $installPage(['errors' => $errors, 'old' => ['name' => $name, 'email' => $email]]);
            return;
        }
        Auth::create($name, $email, $password, false);
        Security::flash('install', 'ok:Admin account created. You can now log in at /admin. Remember to remove INSTALL_TOKEN from .env.');
        redirect('/install');
        return;
    }

    redirect('/install');
});

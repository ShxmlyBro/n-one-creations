<?php
// Create the first admin account (more admins can then be added in Admin > Admins).
//   php bin/create-admin.php "Your Name" you@example.com
// You will be asked to type a password (it is not shown on screen).
require dirname(__DIR__) . '/app/bootstrap.php';

[$script, $name, $email] = $argv + [null, null, null];
if (!$name || !$email || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php bin/create-admin.php \"Your Name\" you@example.com\n");
    exit(1);
}

function ask_hidden(string $prompt): string
{
    echo $prompt;
    $hasStty = DIRECTORY_SEPARATOR === "/" && function_exists("posix_isatty") && posix_isatty(STDIN);
    if ($hasStty) {
        shell_exec('stty -echo');
    }
    $value = rtrim((string) fgets(STDIN), "\r\n");
    if ($hasStty) {
        shell_exec('stty echo');
        echo "\n";
    }
    return $value;
}

try {
    Database::pdo();
} catch (Throwable $e) {
    fwrite(STDERR, "\n" . $e->getMessage() . "\n\n");
    exit(1);
}

$password = getenv('ADMIN_PASSWORD') ?: ask_hidden('Password (min 10 characters): ');
if ($problem = Auth::passwordProblem($password)) {
    fwrite(STDERR, $problem . "\n");
    exit(1);
}
if (!getenv('ADMIN_PASSWORD') && ask_hidden('Repeat password: ') !== $password) {
    fwrite(STDERR, "Passwords do not match.\n");
    exit(1);
}

try {
    Auth::create($name, $email, $password, false);
    echo "Admin created. Log in at /admin with $email\n";
} catch (Throwable $e) {
    fwrite(STDERR, str_contains($e->getMessage(), 'Duplicate') ? "An admin with that email already exists.\n" : "\n" . $e->getMessage() . "\n\n");
    exit(1);
}

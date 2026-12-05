<?php
// Creates APP_KEY in .env (only if it is missing). Run once per environment:
//   php bin/generate-key.php
$envFile = dirname(__DIR__) . '/.env';
if (!is_file($envFile)) {
    fwrite(STDERR, ".env not found. First run: cp .env.example .env\n");
    exit(1);
}
$env = file_get_contents($envFile);
if (preg_match('/^APP_KEY=\S{32,}/m', $env)) {
    echo "APP_KEY already set. Nothing changed.\n";
    exit(0);
}
$key = bin2hex(random_bytes(32));
$env = preg_match('/^APP_KEY=.*$/m', $env)
    ? preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=' . $key, $env)
    : rtrim($env) . "\n\nAPP_KEY=" . $key . "\n";
file_put_contents($envFile, $env);
echo "APP_KEY written to .env\n";

<?php
// Local development only:  php -S localhost:8000 -t public dev-router.php
// Serves real files from public/ directly and sends everything else to index.php,
// the same way public/.htaccess does on the live server.
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file(__DIR__ . '/public' . $path)) {
    return false;
}
require __DIR__ . '/public/index.php';

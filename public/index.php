<?php
declare(strict_types=1);

define('PUBLIC_ROOT', __DIR__);

// Locally the app sits one level up. On cPanel hosting, public/ is copied into
// public_html and the rest of the project lives in ~/n-one-app (outside the web root).
$appRoot = is_file(dirname(__DIR__) . '/app/bootstrap.php')
    ? dirname(__DIR__)
    : dirname(__DIR__) . '/n-one-app';

require $appRoot . '/app/bootstrap.php';
require APP_ROOT . '/app/routes.php';

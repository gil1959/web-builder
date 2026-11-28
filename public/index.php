<?php

use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// Lokasi folder core Laravel.
// Untuk cPanel dengan folder terpisah, letakkan file inti di /home/USER/web-builder-core
// (atau ubah nama folder di bawah sesuai nama folder core Anda di cPanel).
$corePath = is_dir(__DIR__.'/../web-builder-core/bootstrap')
    ? __DIR__.'/../web-builder-core'
    : __DIR__.'/..';

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $corePath.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $corePath.'/vendor/autoload.php';

// Bootstrap Laravel and bind public_path() to this public_html directory...
$app = require_once $corePath.'/bootstrap/app.php';
$app->usePublicPath(__DIR__);

$app->handleRequest(Request::capture());

<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

// Wrong PHP version for the website (the command line may use another one): say so instead of a bare 500.
// Keep this block valid for old PHP versions.
if (PHP_VERSION_ID < 80500) {
    http_response_code(503);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><title>PHP 8.5 needed</title></head>'
        .'<body style="font-family: system-ui, sans-serif; max-width: 40rem; margin: 4rem auto; padding: 0 1rem">'
        .'<h1>PHP 8.5 needed</h1><p>Pulsar needs PHP 8.5 or newer, but this website runs PHP '
        .htmlspecialchars(PHP_VERSION).'.</p><p>Switch the website to PHP 8.5 in the hosting settings for this domain.</p>'
        .'</body></html>';

    return;
}

// Release layout (site/releases/<version>, see App\Support\SiteLayout): right after an update, PHP's path and
// opcode caches can still send requests to the previous release. Hand them to the release `current` points to.
if (basename(dirname(__DIR__, 2)) === 'releases') {
    clearstatcache(true);
    $currentRelease = realpath(dirname(__DIR__, 3).'/current');

    if ($currentRelease !== false && $currentRelease !== dirname(__DIR__) && is_file($currentRelease.'/public/index.php')) {
        if (function_exists('opcache_reset')) {
            opcache_reset();
        }

        require $currentRelease.'/public/index.php';

        return;
    }
}

define('LARAVEL_START', microtime(true));

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = __DIR__.'/../storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require __DIR__.'/../vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once __DIR__.'/../bootstrap/app.php';

$app->handleRequest(Request::capture());

<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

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

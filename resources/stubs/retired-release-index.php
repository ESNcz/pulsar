<?php

// Pulsar removed this release (see App\Updates\RetiredRelease). PHP's path and opcode caches of the web server can
// still send requests here until they expire, so hand them to the release `current` points to.
clearstatcache(true);

if (function_exists('opcache_reset')) {
    opcache_reset();
}

$currentRelease = realpath(dirname(__DIR__, 3).'/current');

if ($currentRelease === false || $currentRelease === dirname(__DIR__) || ! is_file($currentRelease.'/public/index.php')) {
    http_response_code(503);
    header('Retry-After: 60');
    echo 'Pulsar is being updated – try again in a minute.';

    return;
}

require $currentRelease.'/public/index.php';

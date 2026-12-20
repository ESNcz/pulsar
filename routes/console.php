<?php

use App\Support\SiteLayout;
use App\Updates\RetiredRelease;
use App\Updates\UpdateLog;
use App\Updates\UpdateStore;
use Illuminate\Support\Facades\Schedule;

/*
| The scheduler needs one cron entry on the server (docs/deployment.md):
|   * * * * * php /path/to/site/current/artisan schedule:run
*/

// Daily update check at a time derived from the site URL, so sites on one server don't all ask GitHub at once.
$minuteOfDay = crc32((string) config('app.url')) % 300;
Schedule::command('pulsar:update-check')->dailyAt(sprintf('%02d:%02d', 1 + intdiv($minuteOfDay, 60), $minuteOfDay % 60));

// Runs an update only when an admin approved one in Settings → Updates.
Schedule::command('pulsar:update', ['--approved'])->everyMinute();

// Release layout: removed releases keep a forwarding public/index.php for a while (stale PHP caches of the web
// server may still send requests there); put back ones an older updater deleted outright, drop expired ones.
Schedule::call(function (): void {
    $layout = SiteLayout::current();

    if ($layout->usesReleases()) {
        RetiredRelease::restoreMissing($layout->releasesPath(), storage_path(UpdateLog::DIRECTORY));
        RetiredRelease::pruneStubs($layout->releasesPath());
    }
})->everyMinute()->name('pulsar:retired-releases');

// Lets Settings → Updates warn when the cron entry is missing.
Schedule::call(fn () => UpdateStore::current()->beat())->everyMinute()->name('pulsar:heartbeat');

// Activity log entries older than config('activitylog.clean_after_days') (365).
Schedule::command('activitylog:clean', ['--force'])->dailyAt(sprintf('%02d:%02d', 1 + intdiv($minuteOfDay, 60), ($minuteOfDay + 30) % 60));

// Hosts that load pcntl but disable its functions (disable_functions) make every task crash on pcntl_signal():
// releasing the overlap lock on SIGTERM is skipped there.
if (! function_exists('pcntl_signal')) {
    foreach (Schedule::events() as $event) {
        $event->releaseOnTerminationSignals = false;
    }
}

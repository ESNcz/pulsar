<?php

namespace App\Updates;

use App\Support\ReleaseInfo;
use App\Support\SiteLayout;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * Updates a site in the release layout (see SiteLayout) to a new release:
 *
 *  1. backup     database → storage/app/private/backups (plain PHP, see DatabaseBackup)
 *  2. download   release package + checksum, verify SHA-256, unpack into releases/<version>
 *  3. switch     maintenance mode on, `current` → new release (one atomic rename)
 *  4. migrate    the new release's migrations, maintenance mode off
 *  5. health     `php artisan pulsar:health` of the new release, then GET <APP_URL>/health
 *
 * A failure in 1–2 changes nothing on the live site. A failure in 3–5 rolls back: `current` back to the old
 * release, the database restored from the backup by the old release. Every step goes into the update log.
 * Runs in the CLI only (scheduler or SSH): no web time limits, and PHP_BINARY is the CLI php.
 */
final class Updater
{
    /**
     * Seconds to wait for GET /health to report the new version. A running PHP keeps the resolved path of
     * `current` for realpath_cache_ttl seconds (120 by default), so web requests reach the new release only
     * after that.
     */
    private static function httpHealthWait(): int
    {
        return max(150, (int) ini_get('realpath_cache_ttl') + 30);
    }

    public function __construct(
        private readonly SiteLayout $layout,
        private readonly DatabaseBackup $backup,
        private readonly string $php = PHP_BINARY,
    ) {}

    /**
     * Problems that block updating this site, empty when it can be updated.
     *
     * @return list<string>
     */
    public function problems(): array
    {
        $problems = [];

        if (! $this->layout->usesReleases()) {
            $problems[] = 'This site is not in the release layout (site/releases/<version>, site/current, site/shared) – see docs/deployment.md.';

            return $problems;
        }

        if ($this->layout->currentRelease() !== realpath($this->layout->basePath())) {
            $problems[] = 'site/current does not point to this release ('.$this->layout->basePath().').';
        }

        if (! is_writable($this->layout->releasesPath()) || ! is_writable($this->layout->root())) {
            $problems[] = 'PHP cannot write to '.$this->layout->releasesPath().' and '.$this->layout->root().'.';
        }

        if (! class_exists(ZipArchive::class)) {
            $problems[] = 'The PHP zip extension is missing.';
        }

        return $problems;
    }

    /**
     * @throws UpdateFailed When the update failed; `rolledBack` says whether the site is back on the old version.
     */
    public function update(Release $release, UpdateLog $log, ?callable $onStep = null): void
    {
        $from = ReleaseInfo::current()->version();
        $oldRelease = $this->layout->basePath();
        $newRelease = $this->layout->releasePath($release->version);
        $step = function (string $name, string $title) use ($log, $onStep): void {
            $log->step($title);
            $onStep && $onStep($name);
        };

        if (($problems = $this->problems()) !== []) {
            throw new UpdateFailed(implode(' ', $problems), rolledBack: false);
        }

        if (! $release->isNewerThan($from)) {
            throw new UpdateFailed("{$release->version} is not newer than the installed {$from}.", rolledBack: false);
        }

        $log->line("Updating Pulsar {$from} → {$release->version} ({$release->url})");

        // 1–2: nothing on the live site changes yet.
        try {
            $step('backup', 'Backing up the database');
            $backupFile = DatabaseBackup::newPath($from);
            $rows = $this->backup->dump($backupFile, $from);
            $log->line("Saved {$rows} rows to {$backupFile}");

            $step('download', "Downloading {$release->tag}");
            $package = $this->download($release, $log);

            $step('unpack', "Unpacking into {$newRelease}");
            $this->unpack($package, $newRelease, $release->version);
            $this->artisan($newRelease, ['storage:link'], $log);
        } catch (Throwable $exception) {
            File::deleteDirectory($newRelease);
            $log->line('✖ '.$exception->getMessage());
            $log->line('Nothing on the site was changed.');

            throw new UpdateFailed($exception->getMessage(), rolledBack: false, previous: $exception);
        }

        // 3–5: from here a failure rolls back.
        try {
            $step('switch', 'Switching to the new release');
            $this->artisan($oldRelease, ['down', '--retry=60'], $log);
            $this->pointCurrentTo($newRelease);
            $log->line("current → {$newRelease}");

            $step('migrate', 'Running database migrations');
            $this->artisan($newRelease, ['migrate', '--force'], $log, timeout: 900);
            $this->artisan($newRelease, ['up'], $log);

            $step('health', 'Checking the site');
            $this->checkHealth($newRelease, $release->version, $log);
        } catch (Throwable $exception) {
            $log->line('✖ '.$exception->getMessage());

            try {
                $this->rollBack($oldRelease, $newRelease, $backupFile, $log);
            } catch (Throwable $rollbackException) {
                throw new UpdateFailed($exception->getMessage().' – '.$rollbackException->getMessage(), rolledBack: false, previous: $exception);
            }

            throw new UpdateFailed($exception->getMessage(), rolledBack: true, previous: $exception);
        }

        ReleaseInfo::current()->markUpdated();
        $this->cleanUp($package, $log);
        $log->line("✔ Pulsar {$release->version} is live.");
    }

    private function download(Release $release, UpdateLog $log): string
    {
        $directory = storage_path('app/private/pulsar/downloads');
        File::ensureDirectoryExists($directory);
        $package = $directory.'/'.basename(parse_url($release->packageUrl, PHP_URL_PATH) ?: 'pulsar.zip');

        Http::withUserAgent('Pulsar-Updater')->timeout(600)->sink($package)->get($release->packageUrl)->throw();
        $checksumLine = trim(Http::withUserAgent('Pulsar-Updater')->timeout(30)->get($release->checksumUrl)->throw()->body());
        $log->line('Downloaded '.round(filesize($package) / 1048576, 1).' MB');

        if (preg_match('/^([a-f0-9]{64})\s+\*?(\S+)$/i', $checksumLine, $matches) !== 1 || $matches[2] !== basename($package)) {
            throw new RuntimeException("The checksum file is not valid for {$release->tag}.");
        }

        if (! hash_equals(strtolower($matches[1]), (string) hash_file('sha256', $package))) {
            throw new RuntimeException('Checksum mismatch: the downloaded package is damaged or not the published one.');
        }

        $log->line('SHA-256 verified: '.strtolower($matches[1]));

        return $package;
    }

    private function unpack(string $package, string $target, string $version): void
    {
        $partial = $target.'.partial';
        File::deleteDirectory($partial);
        File::deleteDirectory($target);

        $zip = new ZipArchive;

        if ($zip->open($package) !== true || ! $zip->extractTo($partial)) {
            throw new RuntimeException('Cannot unpack the release package.');
        }

        $zip->close();

        if (! is_file($partial.'/artisan') || trim((string) @file_get_contents($partial.'/version.txt')) !== $version) {
            File::deleteDirectory($partial);

            throw new RuntimeException("The package does not contain Pulsar {$version}.");
        }

        File::move($partial, $target);
    }

    /**
     * Replace the `current` link in one step (a rename is atomic), so requests never see a missing link.
     */
    private function pointCurrentTo(string $release): void
    {
        $link = $this->layout->currentLink();
        $temporary = $link.'.new';

        @unlink($temporary);

        if (! symlink('releases/'.basename($release), $temporary) || ! rename($temporary, $link)) {
            throw new RuntimeException("Cannot point {$link} to {$release}.");
        }

        clearstatcache(true);
    }

    private function checkHealth(string $release, string $version, UpdateLog $log): void
    {
        $this->artisan($release, ['pulsar:health'], $log);

        $url = rtrim((string) config('app.url'), '/').'/health';
        $deadline = time() + self::httpHealthWait();

        do {
            try {
                $response = Http::timeout(10)->withUserAgent('Pulsar-Updater')->get($url);
            } catch (Throwable $exception) {
                $log->line("⚠ {$url} not reachable from the server ({$exception->getMessage()}) – skipped the web check.");

                return;
            }

            if ($response->json('version') === $version) {
                if ($response->ok() && $response->json('status') === 'ok') {
                    $log->line("{$url}: ok, version {$version}");

                    return;
                }

                throw new RuntimeException("{$url} answered HTTP {$response->status()}: ".mb_strimwidth($response->body(), 0, 300, '…'));
            }

            sleep(5);
        } while (time() < $deadline);

        $log->line("⚠ {$url} still reports version {$response->json('version')} after ".self::httpHealthWait().' s (PHP path cache); the new release passed its own check.');
    }

    private function rollBack(string $oldRelease, string $newRelease, string $backupFile, UpdateLog $log): void
    {
        $log->step('Rolling back');

        try {
            $this->artisan($oldRelease, ['down', '--retry=60'], $log);
            $this->pointCurrentTo($oldRelease);
            $log->line("current → {$oldRelease}");
            $this->artisan($oldRelease, ['pulsar:backup-restore', $backupFile, '--force'], $log, timeout: 900);
            $this->artisan($oldRelease, ['up'], $log);
            // Requests may already have reached the new release: leave its forwarding index.php.
            RetiredRelease::retire($newRelease);
            $log->line('↩ Rolled back: the site runs the previous version with the database from before the update.');
        } catch (Throwable $exception) {
            $log->line('✖ Rollback failed: '.$exception->getMessage());
            $log->line("The site may be in maintenance mode. Fix the cause, then run in {$oldRelease}: php artisan pulsar:backup-restore {$backupFile} --force && php artisan up");

            throw new RuntimeException('Rollback failed: '.$exception->getMessage(), previous: $exception);
        }
    }

    private function cleanUp(string $package, UpdateLog $log): void
    {
        File::delete($package);

        $current = (string) $this->layout->currentRelease();
        $previous = realpath($this->layout->basePath());
        $releases = collect(File::directories($this->layout->releasesPath()))
            ->reject(fn (string $path): bool => str_ends_with($path, '.partial') || RetiredRelease::isRetired($path))
            ->sortByDesc(fn (string $path): int => (int) filemtime($path))
            ->values();

        foreach ($releases->slice((int) config('pulsar.updates.keep_releases')) as $old) {
            if (! in_array(realpath($old), [$current, $previous], true)) {
                RetiredRelease::retire($old);
                $log->line('Removed old release '.basename($old).' (its public/index.php stays and forwards to the current release)');
            }
        }

        $backups = collect(File::glob(DatabaseBackup::directory().'/*.jsonl.gz'))
            ->sortByDesc(fn (string $path): int => (int) filemtime($path))
            ->values();

        foreach ($backups->slice((int) config('pulsar.updates.keep_backups')) as $old) {
            File::delete($old);
        }
    }

    /**
     * Run `php artisan …` of a release in its own process, so it uses that release's code.
     *
     * @param  list<string>  $arguments
     */
    private function artisan(string $release, array $arguments, UpdateLog $log, int $timeout = 120): void
    {
        $result = Process::path($release)->timeout($timeout)->run([$this->php, 'artisan', ...$arguments, '--no-interaction']);
        $output = trim($result->output()."\n".$result->errorOutput());

        if ($output !== '') {
            $log->line('  '.str_replace("\n", "\n  ", $output));
        }

        if (! $result->successful()) {
            throw new RuntimeException("php artisan {$arguments[0]} failed in ".basename($release)." (exit {$result->exitCode()}).");
        }
    }
}

<?php

namespace App\Console\Commands;

use App\Support\ReleaseInfo;
use App\Updates\Release;
use App\Updates\ReleaseFeed;
use App\Updates\UpdateFailed;
use App\Updates\UpdateLog;
use App\Updates\Updater;
use App\Updates\UpdateStore;
use Carbon\CarbonImmutable;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use RuntimeException;

#[Signature('pulsar:update
    {--approved : Only run an update approved in Settings → Updates (used by the scheduler every minute)}')]
#[Description('Update Pulsar to the latest release: backup, download, switch, migrate, health check, rollback on failure')]
class UpdateCommand extends Command
{
    public function handle(Updater $updater, ReleaseFeed $feed, UpdateStore $store): int
    {
        $approved = (bool) $this->option('approved');

        // The scheduler calls this every minute: stay silent unless an admin approved an update.
        if ($approved && $store->request() === null) {
            return self::SUCCESS;
        }

        if (! config('pulsar.installed')) {
            $this->components->error('Pulsar is not installed yet.');

            return self::FAILURE;
        }

        $exitCode = self::SUCCESS;

        $locked = $store->withLock(function () use ($updater, $feed, $store, $approved, &$exitCode): void {
            $exitCode = $this->runUpdate($updater, $feed, $store, $approved);
        });

        if (! $locked) {
            $this->components->warn('Another update is running.');
        }

        return $exitCode;
    }

    private function runUpdate(Updater $updater, ReleaseFeed $feed, UpdateStore $store, bool $approved): int
    {
        $request = $store->request();
        $store->clearRequest();

        if ($approved && $request === null) {
            return self::SUCCESS;
        }

        $from = ReleaseInfo::current()->version();
        $requestedVersion = $request === null ? null : $request['version'];

        try {
            $release = $feed->latest();
        } catch (RuntimeException $exception) {
            return $this->finishEarly($store, $from, $requestedVersion, 'Cannot get the latest release: '.$exception->getMessage());
        }

        if (! $release->isNewerThan($from)) {
            $this->components->info("Pulsar {$from} is up to date.");

            return $approved ? $this->finishEarly($store, $from, $requestedVersion, "Pulsar {$from} is already up to date.") : self::SUCCESS;
        }

        if ($approved && $requestedVersion !== $release->version) {
            return $this->finishEarly($store, $from, $requestedVersion, "The approved version {$requestedVersion} is no longer the latest ({$release->version}); approve the update again.");
        }

        if (($problems = $updater->problems()) !== []) {
            return $this->finishEarly($store, $from, $release->version, implode(' ', $problems));
        }

        if (! $approved && ! $this->confirmUpdate($from, $release)) {
            return self::SUCCESS;
        }

        return $this->update($updater, $store, $from, $release);
    }

    private function confirmUpdate(?string $from, Release $release): bool
    {
        $this->components->info("Update Pulsar {$from} → {$release->version}");
        $this->components->bulletList([
            'backs up the database to storage/app/private/backups',
            "downloads {$release->tag}, verifies its SHA-256 and unpacks it into releases/{$release->version}",
            'switches the site to it (a few seconds of maintenance mode while migrations run)',
            'checks /health; on any failure the previous version and the database backup are restored',
        ]);

        return $this->confirm('Update now?', true);
    }

    private function update(Updater $updater, UpdateStore $store, ?string $from, Release $release): int
    {
        $log = new UpdateLog($from ?? 'unknown', $release->version, fn (string $line) => $this->line($line));
        $status = [
            'state' => 'running',
            'step' => 'start',
            'from' => $from,
            'to' => $release->version,
            'started_at' => CarbonImmutable::now()->toIso8601String(),
            'finished_at' => null,
            'message' => null,
            'log' => $log->name(),
        ];
        $store->saveStatus($status);

        try {
            $updater->update($release, $log, function (string $step) use ($store, &$status): void {
                $status['step'] = $step;
                $store->saveStatus($status);
            });
            $status = [...$status, 'state' => 'succeeded', 'message' => "Updated to {$release->version}."];
        } catch (UpdateFailed $exception) {
            $status = [...$status, 'state' => $exception->rolledBack ? 'rolled_back' : 'failed', 'message' => $exception->getMessage()];
            Log::error("Pulsar update {$from} → {$release->version} failed: {$exception->getMessage()} (log: storage/logs/updates/{$log->name()})");
        }

        $status['finished_at'] = CarbonImmutable::now()->toIso8601String();
        $store->saveStatus($status);
        $store->addToHistory($status);
        $this->logActivity($status);

        return $status['state'] === 'succeeded' ? self::SUCCESS : self::FAILURE;
    }

    /**
     * An update that ended before it started (nothing changed), recorded so the admin sees why.
     */
    private function finishEarly(UpdateStore $store, ?string $from, ?string $to, string $message): int
    {
        $this->components->error($message);

        $now = CarbonImmutable::now()->toIso8601String();
        $status = [
            'state' => 'failed',
            'step' => 'start',
            'from' => $from,
            'to' => $to,
            'started_at' => $now,
            'finished_at' => $now,
            'message' => $message,
            'log' => null,
        ];
        $store->saveStatus($status);
        $store->addToHistory($status);
        $this->logActivity($status);
        Log::error('Pulsar update did not start: '.$message);

        return self::FAILURE;
    }

    /**
     * @param  array<string, mixed>  $status
     */
    private function logActivity(array $status): void
    {
        $outcome = match ($status['state']) {
            'succeeded' => 'Updated',
            'rolled_back' => 'Update rolled back:',
            default => 'Update failed:',
        };

        rescue(fn () => activity()->event('update')
            ->withProperties(['from' => $status['from'], 'to' => $status['to'], 'state' => $status['state'], 'log' => $status['log']])
            ->log(trim($outcome.' '.($status['from'] ?? '?').' → '.($status['to'] ?? '?'))));
    }
}

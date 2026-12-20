<?php

namespace App\Updates;

use App\Support\ReleaseInfo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * Update state, kept as small JSON files in storage/app/private/pulsar/updates (shared by all releases):
 *
 * - check.json    result of the last update check
 * - request.json  an update the admin approved, waiting for the scheduler
 * - status.json   the update that is running or ran last
 * - history.json  finished updates, newest first
 * - heartbeat     last run of the scheduler
 */
final class UpdateStore
{
    public const HISTORY_SIZE = 20;

    public function __construct(private readonly string $path) {}

    public static function current(): self
    {
        return new self(storage_path('app/private/pulsar/updates'));
    }

    public function path(string $file = ''): string
    {
        return rtrim($this->path.'/'.$file, '/');
    }

    /**
     * @return array{checked_at: string, latest: array<string, mixed>|null, error: string|null}|null
     */
    public function lastCheck(): ?array
    {
        return $this->read('check.json');
    }

    public function saveCheck(?Release $latest, ?string $error = null): void
    {
        $this->write('check.json', [
            'checked_at' => CarbonImmutable::now()->toIso8601String(),
            'latest' => $latest?->toArray(),
            'error' => $error,
        ]);
    }

    public function latestRelease(): ?Release
    {
        $latest = $this->lastCheck()['latest'] ?? null;

        return is_array($latest) ? Release::fromArray($latest) : null;
    }

    /**
     * @return array{version: string, requested_at: string}|null
     */
    public function request(): ?array
    {
        return $this->read('request.json');
    }

    public function approve(string $version): void
    {
        $this->write('request.json', [
            'version' => $version,
            'requested_at' => CarbonImmutable::now()->toIso8601String(),
        ]);
    }

    public function clearRequest(): void
    {
        File::delete($this->path('request.json'));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function status(): ?array
    {
        return $this->read('status.json');
    }

    /**
     * @param  array<string, mixed>  $status
     */
    public function saveStatus(array $status): void
    {
        $this->write('status.json', $status);
    }

    /**
     * Changes whenever an update is approved, starts, moves to another step or ends, and when the installed version
     * changes – Settings → Updates reloads itself when it does.
     */
    public function progress(): string
    {
        $status = $this->status();

        return md5((string) json_encode([
            $this->request()['version'] ?? null,
            $status['state'] ?? null,
            $status['step'] ?? null,
            $status['finished_at'] ?? null,
            ReleaseInfo::current()->version(),
        ]));
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function history(): array
    {
        return array_values($this->read('history.json') ?? []);
    }

    /**
     * @param  array<string, mixed>  $run
     */
    public function addToHistory(array $run): void
    {
        $this->write('history.json', array_slice([$run, ...$this->history()], 0, self::HISTORY_SIZE));
    }

    public function beat(): void
    {
        File::ensureDirectoryExists($this->path());
        File::put($this->path('heartbeat'), CarbonImmutable::now()->toIso8601String());
    }

    public function lastBeat(): ?CarbonImmutable
    {
        try {
            return is_file($this->path('heartbeat'))
                ? CarbonImmutable::parse(trim((string) file_get_contents($this->path('heartbeat'))))
                : null;
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Run the callback while holding the update lock; returns false without running it when another
     * update holds the lock.
     */
    public function withLock(callable $callback): bool
    {
        File::ensureDirectoryExists($this->path());
        $handle = fopen($this->path('update.lock'), 'c');

        if ($handle === false || ! flock($handle, LOCK_EX | LOCK_NB)) {
            return false;
        }

        try {
            $callback();
        } finally {
            flock($handle, LOCK_UN);
            fclose($handle);
        }

        return true;
    }

    /**
     * @return array<mixed>|null
     */
    private function read(string $file): ?array
    {
        $path = $this->path($file);

        if (! is_file($path)) {
            return null;
        }

        $data = json_decode((string) file_get_contents($path), true);

        return is_array($data) ? $data : null;
    }

    /**
     * @param  array<mixed>  $data
     */
    private function write(string $file, array $data): void
    {
        File::ensureDirectoryExists($this->path());
        File::put($this->path($file), (string) json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), lock: true);
    }
}

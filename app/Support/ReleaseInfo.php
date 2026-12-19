<?php

namespace App\Support;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Throwable;

/**
 * The installed Pulsar version (version.txt, set from the release tag by bin/build-release) and
 * when this site was last installed or updated (kept in storage/, which
 * survives updates).
 */
final class ReleaseInfo
{
    public function __construct(
        private readonly string $versionFile,
        private readonly string $lastUpdateFile,
    ) {}

    public static function current(): self
    {
        return new self(
            versionFile: base_path('version.txt'),
            lastUpdateFile: storage_path('app/private/pulsar/last-update'),
        );
    }

    public function version(): ?string
    {
        if (! is_file($this->versionFile)) {
            return null;
        }

        $version = trim((string) file_get_contents($this->versionFile));

        return $version === '' ? null : $version;
    }

    public function lastUpdate(): ?CarbonImmutable
    {
        if (! is_file($this->lastUpdateFile)) {
            return null;
        }

        try {
            return CarbonImmutable::parse(trim((string) file_get_contents($this->lastUpdateFile)));
        } catch (Throwable) {
            return null;
        }
    }

    /**
     * Called by the installer (and later the updater) once a version is in place.
     */
    public function markUpdated(?CarbonImmutable $at = null): void
    {
        File::ensureDirectoryExists(dirname($this->lastUpdateFile));
        File::put($this->lastUpdateFile, ($at ?? CarbonImmutable::now())->toIso8601String(), lock: true);
    }
}

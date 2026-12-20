<?php

namespace App\Updates;

use App\Support\ReleaseInfo;
use RuntimeException;

/**
 * Asks GitHub for the latest release and remembers the answer (Settings → Updates shows it).
 */
final class UpdateChecker
{
    public function __construct(
        private readonly ReleaseFeed $feed,
        private readonly UpdateStore $store,
    ) {}

    /**
     * @return Release|null The latest release when it is newer than the installed version.
     *
     * @throws RuntimeException When GitHub cannot be asked; the error is remembered too.
     */
    public function check(): ?Release
    {
        try {
            $latest = $this->feed->latest();
        } catch (RuntimeException $exception) {
            $this->store->saveCheck($this->store->latestRelease(), $exception->getMessage());

            throw $exception;
        }

        $this->store->saveCheck($latest);

        return $latest->isNewerThan(ReleaseInfo::current()->version()) ? $latest : null;
    }
}

<?php

namespace App\Updates;

use Illuminate\Support\Facades\File;

/**
 * A removed release folder that keeps only public/index.php, which forwards to `current`.
 *
 * The web server's PHP (FPM) caches resolved paths and compiled files and may keep sending requests for
 * public_html/index.php to a release long after `current` moved on – deleting that folder outright then fails every
 * request ("Failed opening required …/index.php", HTTP 500) until PHP is restarted. The stub is removed after
 * STUB_DAYS, when those caches are long gone.
 */
final class RetiredRelease
{
    public const int STUB_DAYS = 30;

    public static function retire(string $release): void
    {
        $stub = (string) file_get_contents(resource_path('stubs/retired-release-index.php'));

        File::deleteDirectory($release);
        File::ensureDirectoryExists($release.'/public');
        File::put($release.'/public/index.php', $stub);
    }

    /**
     * Whether $path is a retired release (only the forwarding stub), not a full one.
     */
    public static function isRetired(string $path): bool
    {
        return is_dir($path) && ! is_file($path.'/artisan');
    }

    /**
     * Puts the stub back for releases the site updated from in the last STUB_DAYS but that are gone – removed by an updater
     * from before this class existed. The versions come from the update logs (<time>-<from>-to-<to>.log).
     *
     * @return list<string> the restored folders
     */
    public static function restoreMissing(string $releasesPath, string $updateLogsPath): array
    {
        $restored = [];

        foreach (File::glob($updateLogsPath.'/*-to-*.log') as $log) {
            if ((int) filemtime($log) < time() - self::STUB_DAYS * 86400
                || ! preg_match('/-(\d+\.\d+\.\d+[^-]*)-to-(\d+\.\d+\.\d+[^.]*)\.log$/', basename($log), $versions)) {
                continue;
            }

            // Only the version updated from: it was live, while the one updated to may still be unpacking.
            $release = $releasesPath.'/'.$versions[1];

            if (! file_exists($release)) {
                self::retire($release);
                $restored[] = $release;
            }
        }

        return $restored;
    }

    /**
     * Deletes stubs older than STUB_DAYS.
     *
     * @return list<string> the removed folders
     */
    public static function pruneStubs(string $releasesPath): array
    {
        $removed = [];

        foreach (File::directories($releasesPath) as $path) {
            if (self::isRetired($path) && ! str_ends_with($path, '.partial') && (int) filemtime($path) < time() - self::STUB_DAYS * 86400) {
                File::deleteDirectory($path);
                $removed[] = $path;
            }
        }

        return $removed;
    }
}

<?php

namespace App\Support;

use FilesystemIterator;
use Illuminate\Foundation\Application;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Where a site's files live. Pulsar runs in one of two layouts:
 *
 * - Single folder (development, or a site that is never updated from the admin):
 *   `.env` and `storage/` inside the app folder.
 * - Release layout, needed by the updater:
 *       site/current → releases/<version>      document root: site/current/public
 *       site/releases/<version>/               one folder per installed version
 *       site/shared/.env, site/shared/storage/ kept across versions (settings, uploads, logs)
 *   Detected when the app folder sits in a folder named "releases".
 */
final class SiteLayout
{
    public function __construct(private readonly string $basePath) {}

    public static function current(): self
    {
        return new self(base_path());
    }

    public function basePath(): string
    {
        return $this->basePath;
    }

    public function usesReleases(): bool
    {
        return basename(dirname($this->basePath)) === 'releases';
    }

    public function root(): string
    {
        return dirname($this->basePath, 2);
    }

    public function releasesPath(): string
    {
        return $this->root().'/releases';
    }

    public function releasePath(string $version): string
    {
        return $this->releasesPath().'/'.$version;
    }

    public function sharedPath(): string
    {
        return $this->root().'/shared';
    }

    public function currentLink(): string
    {
        return $this->root().'/current';
    }

    /**
     * The release `current` points to, or null when the link is missing.
     */
    public function currentRelease(): ?string
    {
        $target = is_link($this->currentLink()) ? realpath($this->currentLink()) : false;

        return $target === false ? null : $target;
    }

    /**
     * In the release layout, read `.env` and keep `storage/` in site/shared. The first request of a
     * new site creates site/shared/storage from the release's empty storage skeleton.
     */
    public function apply(Application $app): void
    {
        if (! $this->usesReleases()) {
            return;
        }

        $storage = $this->sharedPath().'/storage';

        if (! is_dir($storage)) {
            self::copySkeleton($this->basePath.'/storage', $storage);
        }

        $app->useStoragePath($storage);
        $app->useEnvironmentPath($this->sharedPath());
    }

    /**
     * Copy the folder tree and its .gitignore placeholders, nothing else.
     */
    private static function copySkeleton(string $from, string $to): void
    {
        if (! is_dir($to)) {
            @mkdir($to, 0775, true);
        }

        if (! is_dir($from)) {
            return;
        }

        $items = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::SELF_FIRST,
        );

        foreach ($items as $item) {
            $target = $to.'/'.substr($item->getPathname(), strlen($from) + 1);

            if ($item->isDir()) {
                if (! is_dir($target)) {
                    @mkdir($target, 0775, true);
                }
            } elseif ($item->getFilename() === '.gitignore' && ! is_file($target)) {
                @copy($item->getPathname(), $target);
            }
        }
    }
}

<?php

namespace App\Updates;

use RuntimeException;

/**
 * A published Pulsar version with its release package (GitHub Release assets).
 */
final readonly class Release
{
    public function __construct(
        public string $version,
        public string $tag,
        public string $notes,
        public ?string $publishedAt,
        public string $url,
        public string $packageUrl,
        public string $checksumUrl,
    ) {}

    /**
     * @param  array<string, mixed>  $release  One item of the GitHub "releases" API.
     */
    public static function fromGitHub(array $release): self
    {
        $tag = (string) ($release['tag_name'] ?? '');

        if (preg_match('/^v?(\d+\.\d+\.\d+)$/', $tag, $matches) !== 1) {
            throw new RuntimeException("The latest release \"{$tag}\" is not a version tag like v1.2.3.");
        }

        $assets = collect($release['assets'] ?? [])->pluck('browser_download_url', 'name');
        $package = "pulsar-{$tag}.zip";

        if (! $assets->has($package) || ! $assets->has("{$package}.sha256")) {
            throw new RuntimeException("Release {$tag} has no release package yet ({$package} and {$package}.sha256) – try again in a few minutes.");
        }

        return new self(
            version: $matches[1],
            tag: $tag,
            notes: (string) ($release['body'] ?? ''),
            publishedAt: $release['published_at'] ?? null,
            url: (string) ($release['html_url'] ?? ''),
            packageUrl: (string) $assets->get($package),
            checksumUrl: (string) $assets->get("{$package}.sha256"),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            version: (string) $data['version'],
            tag: (string) $data['tag'],
            notes: (string) ($data['notes'] ?? ''),
            publishedAt: $data['published_at'] ?? null,
            url: (string) ($data['url'] ?? ''),
            packageUrl: (string) $data['package_url'],
            checksumUrl: (string) $data['checksum_url'],
        );
    }

    /**
     * @return array{version: string, tag: string, notes: string, published_at: string|null, url: string, package_url: string, checksum_url: string}
     */
    public function toArray(): array
    {
        return [
            'version' => $this->version,
            'tag' => $this->tag,
            'notes' => $this->notes,
            'published_at' => $this->publishedAt,
            'url' => $this->url,
            'package_url' => $this->packageUrl,
            'checksum_url' => $this->checksumUrl,
        ];
    }

    public function isNewerThan(?string $version): bool
    {
        return $version === null || version_compare($this->version, $version, '>');
    }
}

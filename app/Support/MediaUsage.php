<?php

namespace App\Support;

use App\Filament\Blocks\RichTextBlock;
use App\Models\CollectionEntry;
use App\Models\Media;
use App\Models\Page;
use App\Support\Pages\PageBlocks;
use Illuminate\Support\Collection;

/**
 * Where files of the media library are used: pages and collection entries (blocks, images inside rich text, an
 * entry's image, share images) and the site's share image. Shown before a file is deleted.
 */
class MediaUsage
{
    private const int LISTED = 5;

    public function __construct(private readonly SiteSettings $settings) {}

    /**
     * What to say in a delete window, or null when none of the files is used.
     *
     * @param  Collection<int, Media>  $media
     */
    public function warning(Collection $media): ?string
    {
        $places = $this->places($media);

        if ($places === []) {
            return null;
        }

        $more = count($places) - self::LISTED;

        return 'Used on: '.implode(', ', array_slice($places, 0, self::LISTED)).($more > 0 ? " and {$more} more" : '')
            .'. '.($media->count() > 1 ? 'They will disappear from there and cannot be restored.' : 'It will disappear from there and cannot be restored.');
    }

    /**
     * @param  Collection<int, Media>  $media
     * @return list<string> e.g. "Homepage (page)", "Timetravels (Partners)"
     */
    public function places(Collection $media): array
    {
        if ($media->isEmpty()) {
            return [];
        }

        $ids = $media->map(fn (Media $item): int => (int) $item->getKey())->all();
        $paths = $media->flatMap(fn (Media $item): array => $this->paths($item))->all();
        $places = [];

        foreach (Page::query()->select(['id', 'title', 'content', 'seo'])->orderBy('title')->lazy() as $page) {
            if ($this->isUsedIn($page, $ids, $paths)) {
                $places[] = "{$page->title} (page)";
            }
        }

        $entries = CollectionEntry::query()
            ->select(['id', 'collection_id', 'title', 'image_id', 'content', 'seo'])
            ->with('collection:id,name')
            ->orderBy('title')
            ->lazy();

        foreach ($entries as $entry) {
            if (in_array($entry->image_id, $ids, true) || $this->isUsedIn($entry, $ids, $paths)) {
                $places[] = "{$entry->title} ({$entry->collection->name})";
            }
        }

        if (in_array(PageBlocks::mediaId($this->settings->get('seo.image_id')), $ids, true)) {
            $places[] = 'Settings → SEO (share image)';
        }

        return $places;
    }

    /**
     * @param  list<int>  $ids
     * @param  list<string>  $paths
     */
    private function isUsedIn(Page|CollectionEntry $page, array $ids, array $paths): bool
    {
        if (in_array(PageBlocks::mediaId($page->seoValue('image_id')), $ids, true)) {
            return true;
        }

        foreach ($page->content ?? [] as $block) {
            if (in_array(PageBlocks::mediaId($block['data']['image_id'] ?? null), $ids, true)) {
                return true;
            }

            // Rich text only has the files' addresses.
            if ($block['type'] === RichTextBlock::NAME) {
                foreach (PageBlocks::imageSources((string) ($block['data']['body'] ?? '')) as $src) {
                    if (in_array(PageBlocks::storagePath($src), $paths, true)) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    /**
     * The file and its crops, which are deleted with it.
     *
     * @return list<string>
     */
    private function paths(Media $media): array
    {
        return collect((array) $media->curations)
            ->map(fn (mixed $item): mixed => data_get($item, 'curation.path'))
            ->push($media->path)
            ->filter(fn (mixed $path): bool => is_string($path) && $path !== '')
            ->map(fn (string $path): string => ltrim($path, '/'))
            ->values()
            ->all();
    }
}

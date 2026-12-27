<?php

namespace App\Support;

use App\Filament\Blocks\HtmlBlock;
use App\Filament\Blocks\RichTextBlock;
use App\Filament\Pages\SeoSettings;
use App\Filament\Resources\CollectionEntries\CollectionEntryResource;
use App\Filament\Resources\Pages\PageResource;
use App\Models\CollectionEntry;
use App\Models\Media;
use App\Models\Page;
use App\Support\Pages\PageBlocks;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Where files of the media library are used: pages and collection entries (blocks, images inside rich text, an
 * entry's image, share images) and the site's share image. Shown before a file is deleted.
 */
class MediaUsage
{
    public function __construct(private readonly SiteSettings $settings) {}

    /**
     * What to say in a delete window: the places with links to edit them, or that there are none.
     *
     * @param  Collection<int, Media>  $media
     */
    public function warning(Collection $media): Htmlable
    {
        $places = $this->places($media);

        return new HtmlString($places === []
            ? 'Not used on the website. Deleted files cannot be restored.'
            : view('filament.media.usage', ['places' => $places, 'isMany' => $media->count() > 1])->render());
    }

    /**
     * @param  Collection<int, Media>  $media
     * @return list<array{title: string, type: string, url: string}> url: where the place is edited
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
                $places[] = ['title' => $page->title, 'type' => 'Page', 'url' => PageResource::getUrl('edit', ['record' => $page])];
            }
        }

        $entries = CollectionEntry::query()
            ->select(['id', 'collection_id', 'title', 'image_id', 'content', 'seo'])
            ->with('collection:id,name')
            ->orderBy('title')
            ->lazy();

        foreach ($entries as $entry) {
            if (in_array($entry->image_id, $ids, true) || $this->isUsedIn($entry, $ids, $paths)) {
                $places[] = [
                    'title' => $entry->title,
                    'type' => $entry->collection->name,
                    'url' => CollectionEntryResource::getUrl('edit', ['collection' => $entry->collection_id, 'record' => $entry]),
                ];
            }
        }

        if (in_array(PageBlocks::mediaId($this->settings->get('seo.image_id')), $ids, true)) {
            $places[] = ['title' => 'Settings → SEO', 'type' => 'Share image', 'url' => SeoSettings::getUrl()];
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
            if (array_intersect(PageBlocks::mediaIds($block['data']), $ids) !== []) {
                return true;
            }

            if ($block['type'] === HtmlBlock::NAME && array_intersect(PageBlocks::customHtmlPaths($block['data']), $paths) !== []) {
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

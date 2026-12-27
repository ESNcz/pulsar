<?php

namespace App\Support\Pages;

use App\Filament\Blocks\BannerBlock;
use App\Filament\Blocks\ButtonsBlock;
use App\Filament\Blocks\CollectionBlock;
use App\Filament\Blocks\GalleryBlock;
use App\Filament\Blocks\HtmlBlock;
use App\Filament\Blocks\ImageBlock;
use App\Filament\Blocks\RichTextBlock;
use App\Filament\Blocks\TextImageBlock;
use App\Models\CollectionEntry;
use App\Models\Media;
use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Turns the stored blocks of a page or a collection entry into what the visitor views (resources/views/blocks) need: sanitised HTML, the images
 * from the media library (loaded in one query) and the collections' items for the requested page. Views do no
 * queries. Unknown or empty blocks are skipped.
 */
class PageBlocks
{
    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function for(Page|CollectionEntry $page, Request $request): array
    {
        $blocks = collect(array_values(PageLinks::resolve($page->content ?? [])));
        $media = $this->media($blocks);
        $collectionNumber = 0;

        // A closure with "use (&…)", not fn: an arrow function gets a copy of the counter, so every collection
        // would be number 1 and they would all page together.
        return $blocks
            ->map(function (array $block) use ($media, $request, &$collectionNumber): ?array {
                return match ($block['type']) {
                    RichTextBlock::NAME => $this->richText($block['data']),
                    ImageBlock::NAME => $this->image($block['data'], $media),
                    TextImageBlock::NAME => $this->textImage($block['data'], $media),
                    BannerBlock::NAME => $this->banner($block['data'], $media),
                    GalleryBlock::NAME => $this->gallery($block['data'], $media),
                    HtmlBlock::NAME => $this->customHtml($block['data']),
                    ButtonsBlock::NAME => $this->buttons($block['data']),
                    CollectionBlock::NAME => $this->collection($block['data'], ++$collectionNumber, $request),
                    default => null,
                };
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Rich text as stored by the editor, run through Filament's HTML sanitiser (keeps alignment, tables, images).
     */
    public static function html(?string $html): string
    {
        return filled($html) ? Str::sanitizeHtml($html) : '';
    }

    /**
     * An image in rich text whose file was deleted from the media library: the text only has the file's address
     * (/storage/…). Images from other sites are never missing here.
     */
    public static function isDeletedImage(string $src): bool
    {
        $path = self::storagePath($src);

        return $path !== null && ! rescue(fn (): bool => Storage::disk('public')->exists($path), false, report: false);
    }

    /**
     * The path on the public disk of a file on this site ("/storage/photo.webp" → "photo.webp"), null for other addresses.
     */
    public static function storagePath(string $src): ?string
    {
        $url = parse_url($src);

        if (! is_array($url) || ! in_array($url['host'] ?? null, [null, request()->getHost(), parse_url((string) config('app.url'), PHP_URL_HOST)], true)) {
            return null;
        }

        $path = rawurldecode($url['path'] ?? '');

        return str_starts_with($path, '/storage/') ? Str::after($path, '/storage/') : null;
    }

    /**
     * Addresses of files on the public disk anywhere in a text (HTML attributes, url() in CSS).
     */
    public const string STORAGE_ADDRESS = '~(?:https?://[^/\s"\'()<>]+)?/storage/[^\s"\'()<>]+~i';

    /**
     * The paths of the files a Custom HTML block uses, as in storagePath().
     *
     * @param  array<string, mixed>  $data
     * @return list<string>
     */
    public static function customHtmlPaths(array $data): array
    {
        preg_match_all(self::STORAGE_ADDRESS, self::text($data, 'html').' '.self::text($data, 'css'), $matches);

        return array_values(array_filter(array_map(fn (string $url): ?string => self::storagePath(html_entity_decode($url)), $matches[0])));
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private static function text(array $data, string $key): string
    {
        return is_string($data[$key] ?? null) ? $data[$key] : '';
    }

    /**
     * The addresses of all images in rich text, in order.
     *
     * @return list<string>
     */
    public static function imageSources(string $html): array
    {
        preg_match_all('/<img\b[^>]*\bsrc="([^"]+)"/i', $html, $matches);

        return array_map(fn (string $src): string => html_entity_decode($src), $matches[1]);
    }

    /**
     * Without images whose file was deleted, and without links that had nothing but such an image in them.
     */
    private static function withoutDeletedImages(string $html): string
    {
        $kept = (string) preg_replace_callback(
            '/<img\b[^>]*\bsrc="([^"]*)"[^>]*>/i',
            fn (array $image): string => self::isDeletedImage(html_entity_decode($image[1])) ? '' : $image[0],
            $html,
        );

        return $kept === $html ? $html : (string) preg_replace('~<a\b[^>]*>\s*</a>~i', '', $kept);
    }

    /**
     * Adds srcset and sizes to images from the media library, which rich text knows only by their address.
     */
    private static function withSmallerVersions(string $html): string
    {
        $paths = array_values(array_unique(array_filter(array_map(self::storagePath(...), self::imageSources($html)))));

        if ($paths === []) {
            return $html;
        }

        $media = Media::query()->where('disk', 'public')->whereIn('path', $paths)->get()->keyBy('path');

        return (string) preg_replace_callback(
            '/<img\b(?=[^>]*\bsrc="([^"]*)")/i',
            function (array $image) use ($media): string {
                $item = $media->get(self::storagePath(html_entity_decode($image[1])) ?? '');
                $srcset = $item?->srcset();

                return $srcset === null ? $image[0] : '<img srcset="'.e($srcset).'" sizes="min(100vw, 48rem, '.$item->width.'px)"';
            },
            $html,
        );
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{type: string, data: array<string, mixed>}|null
     */
    private function richText(array $data): ?array
    {
        $body = self::withoutDeletedImages(self::html(is_string($data['body'] ?? null) ? $data['body'] : null));

        return trim(strip_tags($body, '<img><table>')) === '' ? null : ['type' => RichTextBlock::NAME, 'data' => ['body' => self::withSmallerVersions($body)]];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Collection<int, Media>  $media
     * @return array{type: string, data: array<string, mixed>}|null
     */
    private function image(array $data, Collection $media): ?array
    {
        $image = $this->imageData($data, $media);

        if ($image === null) {
            return null;
        }

        return ['type' => ImageBlock::NAME, 'data' => [
            'image' => $image,
            'caption' => filled($data['caption'] ?? null) ? (string) $data['caption'] : null,
            'link' => self::safeLink($data['link'] ?? null),
            'width' => ($data['width'] ?? null) === 'full' ? 'full' : 'content',
        ]];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Collection<int, Media>  $media
     * @return array{type: string, data: array<string, mixed>}|null
     */
    private function textImage(array $data, Collection $media): ?array
    {
        $image = $this->imageData($data, $media);
        $body = self::html(is_string($data['body'] ?? null) ? $data['body'] : null);
        $body = trim(strip_tags($body)) === '' ? null : self::withSmallerVersions($body);

        if ($image === null && $body === null) {
            return null;
        }

        return ['type' => TextImageBlock::NAME, 'data' => [
            'image' => $image,
            'body' => $body,
            'position' => ($data['image_position'] ?? null) === 'left' ? 'left' : 'right',
        ]];
    }

    /**
     * Slides without a title are left out.
     *
     * @param  array<string, mixed>  $data
     * @param  Collection<int, Media>  $media
     * @return array{type: string, data: array<string, mixed>}|null
     */
    private function banner(array $data, Collection $media): ?array
    {
        $slides = collect((array) ($data['slides'] ?? []))
            ->filter(fn (mixed $slide): bool => is_array($slide) && filled($slide['title'] ?? null))
            ->map(fn (array $slide): array => [
                'title' => (string) $slide['title'],
                'text' => filled($slide['text'] ?? null) ? (string) $slide['text'] : null,
                'link' => self::safeLink($slide['link'] ?? null),
                'image' => $this->imageData($slide, $media),
            ])
            ->values()
            ->all();

        return $slides === [] ? null : ['type' => BannerBlock::NAME, 'data' => [
            'slides' => $slides,
            'seconds' => max(BannerBlock::MIN_SECONDS, min(BannerBlock::MAX_SECONDS, (int) ($data['seconds'] ?? BannerBlock::DEFAULT_SECONDS))),
        ]];
    }

    /**
     * Deleted images are left out.
     *
     * @param  array<string, mixed>  $data
     * @param  Collection<int, Media>  $media
     * @return array{type: string, data: array<string, mixed>}|null
     */
    private function gallery(array $data, Collection $media): ?array
    {
        $images = collect(self::galleryIds($data))
            ->map(fn (int $id): ?array => ($image = $this->imageData(['image_id' => $id], $media)) === null
                ? null
                : [...$image, 'sizes' => (string) $media->get($id)?->sizesForHeight(320)])
            ->filter()
            ->values()
            ->all();

        return $images === [] ? null : ['type' => GalleryBlock::NAME, 'data' => [
            'title' => filled($data['title'] ?? null) ? (string) $data['title'] : null,
            'images' => $images,
        ]];
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<int>
     */
    private static function galleryIds(array $data): array
    {
        return array_values(array_map(intval(...), array_filter((array) ($data['image_ids'] ?? []), is_numeric(...))));
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{type: string, data: array<string, mixed>}|null
     */
    private function customHtml(array $data): ?array
    {
        $html = trim(self::withoutDeletedImages(self::html(self::text($data, 'html'))));

        return $html === '' ? null : ['type' => HtmlBlock::NAME, 'data' => ['html' => $html, 'css' => CustomCss::scoped($data['css'] ?? null)]];
    }

    private static function safeLink(mixed $link): ?string
    {
        return is_string($link) && preg_match(PageLinks::ADDRESS_PATTERN, $link) === 1 ? $link : null;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array{type: string, data: array<string, mixed>}|null
     */
    private function buttons(array $data): ?array
    {
        $buttons = collect((array) ($data['buttons'] ?? []))
            ->filter(fn (mixed $button): bool => is_array($button)
                && filled($button['label'] ?? null)
                && is_string($button['url'] ?? null)
                && preg_match(PageLinks::ADDRESS_PATTERN, $button['url']) === 1)
            ->map(fn (array $button): array => [
                'label' => (string) $button['label'],
                'url' => $button['url'],
                'type' => array_key_exists($button['type'] ?? null, ButtonsBlock::TYPES) ? $button['type'] : 'solid',
            ])
            ->values()
            ->all();

        return $buttons === [] ? null : ['type' => ButtonsBlock::NAME, 'data' => ['buttons' => $buttons]];
    }

    /**
     * The entries for the requested page. The first collection on a page reads ?page=, the next ?page2=, … With
     * "Load more", ?page=3 shows the first three pages at once, so a reload or a shared link keeps what was loaded.
     * A page number past the last one is a 404.
     *
     * @param  array<string, mixed>  $data
     * @return array{type: string, data: array<string, mixed>}|null
     */
    private function collection(array $data, int $number, Request $request): ?array
    {
        $collection = CollectionBlock::find($data['collection'] ?? null);

        if ($collection === null) {
            return null;
        }

        $template = array_key_exists($data['template'] ?? null, CollectionBlock::TEMPLATES) ? $data['template'] : 'cards';
        $perPage = max(1, min(100, (int) ($data['per_page'] ?? 12)));
        $paging = array_key_exists($data['paging'] ?? null, CollectionBlock::PAGING) ? $data['paging'] : 'pages';
        $pageName = $number === 1 ? 'page' : 'page'.$number;
        $page = max(1, (int) $request->query($pageName, '1'));
        $query = $collection->publishedEntries(CollectionBlock::ids($data['tags'] ?? []))->with(['image', 'tags']);
        $total = (clone $query)->count();
        $lastPage = max(1, (int) ceil($total / $perPage));

        if ($paging !== 'none' && $page > $lastPage) {
            throw new NotFoundHttpException;
        }

        $paginator = null;
        $nextUrl = null;

        if ($paging === 'pages') {
            $paginator = $query->paginate($perPage, pageName: $pageName, page: $page)->withQueryString();
            $items = collect($paginator->items());
        } elseif ($paging === 'load_more') {
            $items = $query->limit($page * $perPage)->get();
            $nextUrl = $page < $lastPage ? $request->fullUrlWithQuery([$pageName => $page + 1]) : null;
        } else {
            $items = $query->limit($perPage)->get();
        }

        // For the entries' addresses and dates, without a query per entry.
        $items->each(fn (CollectionEntry $entry): CollectionEntry => $entry->setRelation('collection', $collection));

        return ['type' => CollectionBlock::NAME, 'data' => [
            'id' => 'collection-'.$number,
            'template' => $template,
            'items' => $items,
            'paginator' => $paginator instanceof LengthAwarePaginator ? $paginator : null,
            'next_url' => $nextUrl,
        ]];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Collection<int, Media>  $media
     * @return array{url: string, srcset: ?string, alt: string, width: ?int, height: ?int, position: string}|null
     */
    private function imageData(array $data, Collection $media): ?array
    {
        $item = $media->get(self::mediaId($data['image_id'] ?? null));

        if (! $item instanceof Media) {
            return null;
        }

        return [
            'url' => (string) $item->url,
            'srcset' => $item->srcset(),
            'alt' => (string) $item->alt,
            'width' => $item->width,
            'height' => $item->height,
            'position' => $item->objectPosition(),
        ];
    }

    /**
     * @param  Collection<int, mixed>  $blocks
     * @return Collection<int, Media>
     */
    private function media(Collection $blocks): Collection
    {
        $ids = $blocks
            ->flatMap(fn (array $block): array => self::mediaIds($block['data']))
            ->unique()
            ->values();

        return $ids->isEmpty() ? collect() : Media::query()->whereKey($ids)->get()->keyBy('id');
    }

    /**
     * The media library images a block uses, in order: its own, those of its slides and of a gallery.
     *
     * @param  array<string, mixed>  $data
     * @return list<int>
     */
    public static function mediaIds(array $data): array
    {
        return collect([$data, ...(array) ($data['slides'] ?? [])])
            ->map(fn (mixed $item): ?int => self::mediaId($item['image_id'] ?? null))
            ->merge(self::galleryIds($data))
            ->filter()
            ->values()
            ->all();
    }

    public static function mediaId(mixed $id): ?int
    {
        $id = is_array($id) ? array_values($id)[0] ?? null : $id;

        return is_numeric($id) ? (int) $id : null;
    }
}

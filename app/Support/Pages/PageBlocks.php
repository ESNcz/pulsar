<?php

namespace App\Support\Pages;

use App\Filament\Blocks\CollectionBlock;
use App\Filament\Blocks\ImageBlock;
use App\Filament\Blocks\RichTextBlock;
use App\Filament\Blocks\TextImageBlock;
use App\Models\Media;
use App\Models\Page;
use App\Support\Collections\Collections;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Turns a page's stored blocks into what the visitor views (resources/views/blocks) need: sanitised HTML, the images
 * from the media library (loaded in one query) and the collections' items for the requested page. Views do no
 * queries. Unknown or empty blocks are skipped.
 */
class PageBlocks
{
    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    public function for(Page $page, Request $request): array
    {
        $blocks = collect($page->content ?? []);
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
     * @param  array<string, mixed>  $data
     * @return array{type: string, data: array<string, mixed>}|null
     */
    private function richText(array $data): ?array
    {
        $body = self::html(is_string($data['body'] ?? null) ? $data['body'] : null);

        return trim(strip_tags($body, '<img><table>')) === '' ? null : ['type' => RichTextBlock::NAME, 'data' => ['body' => $body]];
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
            'link' => is_string($data['link'] ?? null) && preg_match(ImageBlock::LINK_PATTERN, $data['link']) ? $data['link'] : null,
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
        $body = trim(strip_tags($body)) === '' ? null : $body;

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
     * The items for the requested page. The first collection on a page reads ?page=, the next ?page2=, … With
     * "Load more", ?page=3 shows the first three pages at once, so a reload or a shared link keeps what was loaded.
     * A page number past the last one is a 404.
     *
     * @param  array<string, mixed>  $data
     * @return array{type: string, data: array<string, mixed>}|null
     */
    private function collection(array $data, int $number, Request $request): ?array
    {
        $source = Collections::find(is_string($data['source'] ?? null) ? $data['source'] : null);

        if ($source === null) {
            return null;
        }

        $options = (array) ($data[$source::key()] ?? []);
        $perPage = max(1, min(100, (int) ($data['per_page'] ?? 12)));
        $paging = array_key_exists($data['paging'] ?? null, CollectionBlock::PAGING) ? $data['paging'] : 'pages';
        $pageName = $number === 1 ? 'page' : 'page'.$number;
        $page = max(1, (int) $request->query($pageName, '1'));
        $query = $source::query($options);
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

        return ['type' => CollectionBlock::NAME, 'data' => [
            'id' => 'collection-'.$number,
            'source' => $source::key(),
            'options' => $options,
            'items' => $items,
            'paginator' => $paginator instanceof LengthAwarePaginator ? $paginator : null,
            'next_url' => $nextUrl,
        ]];
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  Collection<int, Media>  $media
     * @return array{url: string, alt: string, width: ?int, height: ?int}|null
     */
    private function imageData(array $data, Collection $media): ?array
    {
        $item = $media->get(self::mediaId($data['image_id'] ?? null));

        if (! $item instanceof Media) {
            return null;
        }

        return [
            'url' => (string) $item->url,
            'alt' => (string) (filled($data['alt'] ?? null) ? $data['alt'] : $item->alt),
            'width' => $item->width,
            'height' => $item->height,
        ];
    }

    /**
     * @param  Collection<int, mixed>  $blocks
     * @return Collection<int, Media>
     */
    private function media(Collection $blocks): Collection
    {
        $ids = $blocks
            ->whereIn('type', [ImageBlock::NAME, TextImageBlock::NAME])
            ->map(fn (array $block): ?int => self::mediaId($block['data']['image_id'] ?? null))
            ->filter()
            ->unique()
            ->values();

        return $ids->isEmpty() ? collect() : Media::query()->whereKey($ids)->get()->keyBy('id');
    }

    private static function mediaId(mixed $id): ?int
    {
        $id = is_array($id) ? array_values($id)[0] ?? null : $id;

        return is_numeric($id) ? (int) $id : null;
    }
}

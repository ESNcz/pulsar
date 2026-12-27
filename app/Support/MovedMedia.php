<?php

namespace App\Support;

use App\Filament\Blocks\HtmlBlock;
use App\Models\CollectionEntry;
use App\Models\Media;
use App\Models\Page;
use App\Support\Pages\PageBlocks;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Images inside rich text are stored with the file's address, so they have to follow when a file in the media library
 * is renamed or replaced by another type. Everything else refers to the file by its id.
 */
class MovedMedia
{
    /**
     * The addresses of the file and its crops as last saved; read before anything is saved again.
     *
     * @return array{path: ?string, crops: list<string>}
     */
    public static function savedPaths(Media $media): array
    {
        $path = $media->getOriginal('path');

        return ['path' => is_string($path) ? $path : null, 'crops' => self::crops($media->getOriginal('curations'))];
    }

    /**
     * Changes the addresses in all pages and entries, without a new "last changed" date or activity log entry.
     *
     * @param  array{path: ?string, crops: list<string>}  $before
     */
    public function follow(Media $media, array $before): void
    {
        $moved = $this->moved($media, $before);

        if ($moved === [] || $media->disk !== 'public') {
            return;
        }

        foreach ([Page::class, CollectionEntry::class] as $model) {
            foreach ($model::query()->select(['id', 'content'])->lazyById() as $page) {
                $content = $page->content ?? [];
                $changed = array_map(function (array $block) use ($moved): array {
                    if (is_string($block['data']['body'] ?? null)) {
                        $block['data']['body'] = $this->replace($block['data']['body'], $moved);
                    }

                    if ($block['type'] === HtmlBlock::NAME) {
                        foreach (['html', 'css'] as $key) {
                            if (is_string($block['data'][$key] ?? null)) {
                                $block['data'][$key] = $this->replaceAddresses($block['data'][$key], $moved);
                            }
                        }
                    }

                    return $block;
                }, $content);

                if ($changed !== $content) {
                    DB::table($page->getTable())->where('id', $page->id)->update(['content' => json_encode($changed, JSON_THROW_ON_ERROR)]);
                }
            }
        }
    }

    /**
     * @param  array{path: ?string, crops: list<string>}  $before
     * @return array<string, string> old path => new path
     */
    private function moved(Media $media, array $before): array
    {
        $moved = $before['path'] === null ? [] : [ltrim($before['path'], '/') => ltrim($media->path, '/')];
        $crops = self::crops($media->curations);

        // A renamed file takes its crops to a new folder; their own names stay.
        foreach ($before['crops'] as $old) {
            foreach ($crops as $new) {
                if (basename($old) === basename($new)) {
                    $moved[$old] = $new;
                }
            }
        }

        return array_filter($moved, fn (string $new, string $old): bool => $new !== $old, ARRAY_FILTER_USE_BOTH);
    }

    /**
     * @param  array<string, string>  $moved
     */
    private function replace(string $html, array $moved): string
    {
        return (string) preg_replace_callback('/(<img\b[^>]*\bsrc=")([^"]*)"/i', function (array $image) use ($moved): string {
            $new = $moved[PageBlocks::storagePath(html_entity_decode($image[2])) ?? ''] ?? null;

            return $new === null ? $image[0] : $image[1].e(Storage::disk('public')->url($new)).'"';
        }, $html);
    }

    /**
     * In a Custom HTML block an address can be anywhere, e.g. in url() of its CSS.
     *
     * @param  array<string, string>  $moved
     */
    private function replaceAddresses(string $code, array $moved): string
    {
        return (string) preg_replace_callback(PageBlocks::STORAGE_ADDRESS, function (array $address) use ($moved): string {
            $new = $moved[PageBlocks::storagePath(html_entity_decode($address[0])) ?? ''] ?? null;

            // Brackets and spaces would end url() in CSS.
            return $new === null ? $address[0] : str_replace([' ', '(', ')', "'"], ['%20', '%28', '%29', '%27'], Storage::disk('public')->url($new));
        }, $code);
    }

    /**
     * @return list<string>
     */
    private static function crops(mixed $curations): array
    {
        return collect((array) $curations)
            ->map(fn (mixed $item): mixed => data_get($item, 'curation.path'))
            ->filter(fn (mixed $path): bool => is_string($path) && $path !== '')
            ->map(fn (string $path): string => ltrim($path, '/'))
            ->values()
            ->all();
    }
}

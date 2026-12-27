<?php

namespace App\Models\Concerns;

use App\Filament\Blocks\BannerBlock;
use App\Filament\Blocks\HtmlBlock;
use App\Filament\Blocks\RichTextBlock;
use App\Filament\Blocks\TextImageBlock;

/**
 * Content built from page blocks (the "content" column) with optional SEO overrides ("seo"): pages and collection
 * entries.
 *
 * @property bool $show_title
 * @property list<array{type: string, data: array<string, mixed>}>|null $content
 * @property array<string, mixed>|null $seo
 */
trait HasBlocks
{
    public function initializeHasBlocks(): void
    {
        $this->mergeCasts(['show_title' => 'boolean', 'content' => 'array', 'seo' => 'array']);
    }

    /**
     * HTML of all text in the blocks (rich text, text and image, custom HTML, the text of banners), in order.
     */
    public function contentHtml(): string
    {
        return collect($this->content ?? [])
            ->map(fn (array $block): string => match ($block['type']) {
                RichTextBlock::NAME, TextImageBlock::NAME => (string) ($block['data']['body'] ?? ''),
                HtmlBlock::NAME => is_string($block['data']['html'] ?? null) ? $block['data']['html'] : '',
                BannerBlock::NAME => collect((array) ($block['data']['slides'] ?? []))->filter(fn (mixed $slide): bool => filled($slide['title'] ?? null))->map(fn (mixed $slide): string => '<p>'.e((string) ($slide['text'] ?? '')).'</p>')->implode("\n"),
                default => '',
            })
            ->filter()
            ->implode("\n");
    }

    public function seoValue(string $key): mixed
    {
        $value = $this->seo[$key] ?? null;

        return blank($value) ? null : $value;
    }
}

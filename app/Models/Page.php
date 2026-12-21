<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Filament\Blocks\RichTextBlock;
use App\Filament\Blocks\TextImageBlock;
use App\Models\Concerns\HasPublishStatus;
use App\Models\Concerns\RecordsActivity;
use App\Support\Navigation\Homepage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * A content page: blocks (rich text for now) plus optional SEO overrides.
 *
 * @property int $id
 * @property string $title
 * @property bool $show_title the title as the page's heading; off = only for screen readers (the homepage: always)
 * @property string $slug
 * @property PageStatus $status
 * @property list<array{type: string, data: array<string, mixed>}>|null $content
 * @property array<string, mixed>|null $seo
 * @property-read MenuLink|null $menuLink
 */
class Page extends Model
{
    use HasPublishStatus;
    use RecordsActivity;

    /**
     * Slugs the app already uses at the top level (admin, setup, files, health…).
     */
    public const array RESERVED_SLUGS = ['admin', 'setup', 'health', 'storage', 'livewire', 'curator', 'filament', 'build', 'images', 'up', 'styleguide'];

    protected $fillable = ['title', 'show_title', 'slug', 'status', 'content', 'seo'];

    protected $attributes = [
        'status' => 'draft',
        'show_title' => true,
    ];

    /**
     * A deleted page leaves the navigation; the links under its link move up a level.
     */
    protected static function booted(): void
    {
        static::deleting(function (Page $page): void {
            $page->menuLink?->delete();
        });
    }

    protected function casts(): array
    {
        return [
            'show_title' => 'boolean',
            'content' => 'array',
            'seo' => 'array',
        ];
    }

    /**
     * The page's link in the navigation, if it is in it.
     *
     * @return HasOne<MenuLink, $this>
     */
    public function menuLink(): HasOne
    {
        return $this->hasOne(MenuLink::class);
    }

    /**
     * HTML of all text in the blocks (rich text, text and image), in order.
     */
    public function contentHtml(): string
    {
        return collect($this->content ?? [])
            ->whereIn('type', [RichTextBlock::NAME, TextImageBlock::NAME])
            ->map(fn (array $block): string => (string) ($block['data']['body'] ?? ''))
            ->implode("\n");
    }

    /**
     * Where visitors find the page: "/" for the homepage, else "/{slug}".
     */
    public function url(): string
    {
        return url(Homepage::current()->is($this) ? '/' : $this->slug);
    }

    public function seoValue(string $key): mixed
    {
        $value = $this->seo[$key] ?? null;

        return blank($value) ? null : $value;
    }
}

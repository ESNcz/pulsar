<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Filament\Blocks\RichTextBlock;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * A content page: blocks (rich text for now) plus optional SEO overrides.
 *
 * @property int $id
 * @property string $title
 * @property string $slug
 * @property PageStatus $status
 * @property list<array{type: string, data: array<string, mixed>}>|null $content
 * @property array<string, mixed>|null $seo
 */
class Page extends Model
{
    use RecordsActivity;

    /**
     * Slugs the app already uses at the top level (admin, setup, files, health…).
     */
    public const array RESERVED_SLUGS = ['admin', 'setup', 'health', 'storage', 'livewire', 'curator', 'filament', 'build', 'images', 'up'];

    protected $fillable = ['title', 'slug', 'status', 'content', 'seo'];

    protected $attributes = [
        'status' => 'draft',
    ];

    protected function casts(): array
    {
        return [
            'status' => PageStatus::class,
            'content' => 'array',
            'seo' => 'array',
        ];
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopePublished(Builder $query): void
    {
        $query->where('status', PageStatus::Published);
    }

    /**
     * HTML of all rich text blocks, in order.
     */
    public function contentHtml(): string
    {
        return collect($this->content ?? [])
            ->where('type', RichTextBlock::NAME)
            ->map(fn (array $block): string => (string) ($block['data']['body'] ?? ''))
            ->implode("\n");
    }

    public function seoValue(string $key): mixed
    {
        $value = $this->seo[$key] ?? null;

        return blank($value) ? null : $value;
    }
}

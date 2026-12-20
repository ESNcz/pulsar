<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A navigation link: to a page of the site (page_id) or to an external URL (url), optionally under another link.
 *
 * @property int $id
 * @property int|null $parent_id
 * @property int|null $page_id
 * @property string|null $url
 * @property string|null $label
 * @property bool $new_tab
 * @property int $sort_order
 * @property-read Page|null $page
 * @property-read MenuLink|null $parent
 * @property-read string $title
 */
class MenuLink extends Model
{
    use RecordsActivity;

    protected $fillable = ['parent_id', 'page_id', 'url', 'label', 'new_tab', 'sort_order'];

    protected $attributes = [
        'new_tab' => false,
        'sort_order' => 0,
    ];

    protected function casts(): array
    {
        return [
            'new_tab' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * A link leads to a page or to a URL, never both; deleting it moves its children up to its parent.
     */
    protected static function booted(): void
    {
        static::saving(function (MenuLink $link): void {
            if ($link->page_id !== null) {
                $link->url = null;
            }
        });

        static::deleting(function (MenuLink $link): void {
            self::query()->where('parent_id', $link->id)->update(['parent_id' => $link->parent_id]);
        });
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /**
     * @return BelongsTo<self, $this>
     */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /**
     * @return HasMany<self, $this>
     */
    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function isExternal(): bool
    {
        return $this->page_id === null;
    }

    /**
     * The text shown in the navigation: the label, else the page title (also names the link in the activity log).
     *
     * @return Attribute<string, never>
     */
    protected function title(): Attribute
    {
        return Attribute::get(fn (): string => filled($this->label) ? $this->label : ($this->page->title ?? (string) $this->url));
    }
}

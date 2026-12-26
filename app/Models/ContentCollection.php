<?php

namespace App\Models;

use App\Enums\CollectionOrder;
use App\Enums\EntryLayout;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A collection made in the admin, e.g. "Partners" or "News". Its entries have their own pages at /{prefix}/{slug}
 * and are listed on pages with the Collection block. (Not named Collection, to keep it apart from Laravel's.)
 *
 * @property int $id
 * @property string $name
 * @property string $prefix
 * @property CollectionOrder $order_by
 * @property EntryLayout $layout how the top of its entries' pages looks
 */
class ContentCollection extends Model
{
    use RecordsActivity;

    protected $table = 'collections';

    protected $fillable = ['name', 'prefix', 'order_by', 'layout'];

    protected $attributes = [
        'order_by' => 'manual',
        'layout' => 'standard',
    ];

    protected function casts(): array
    {
        return [
            'order_by' => CollectionOrder::class,
            'layout' => EntryLayout::class,
        ];
    }

    /**
     * @return HasMany<CollectionEntry, $this>
     */
    public function entries(): HasMany
    {
        return $this->hasMany(CollectionEntry::class, 'collection_id');
    }

    /**
     * @return HasMany<CollectionTag, $this>
     */
    public function tags(): HasMany
    {
        return $this->hasMany(CollectionTag::class, 'collection_id')->orderBy('sort');
    }

    public function isByDate(): bool
    {
        return $this->order_by === CollectionOrder::Date;
    }

    /**
     * The published entries in the collection's order, optionally only those with one of the tags.
     *
     * @param  list<int>  $tagIds
     * @return Builder<CollectionEntry>
     */
    public function publishedEntries(array $tagIds = []): Builder
    {
        return CollectionEntry::query()
            ->whereBelongsTo($this, 'collection')
            ->published()
            ->when($tagIds !== [], fn (Builder $query) => $query->whereHas('tags', fn (Builder $query) => $query->whereKey($tagIds)))
            ->inOrderOf($this);
    }
}

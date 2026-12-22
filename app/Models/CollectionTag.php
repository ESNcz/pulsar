<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A tag of one collection, e.g. "Local discounts" of Partners.
 *
 * @property int $id
 * @property int $collection_id
 * @property string $name
 * @property int $sort
 */
class CollectionTag extends Model
{
    use RecordsActivity;

    /** ESN colours given to the tags in their order (x-site.badge colours). */
    public const array COLOURS = ['green', 'cyan', 'magenta', 'orange', 'dark-blue'];

    protected $fillable = ['collection_id', 'name', 'sort'];

    protected static function booted(): void
    {
        // New items go to the end of the order.
        static::creating(function (self $model): void {
            $model->sort = $model->sort ?: ((int) static::query()->where('collection_id', $model->collection_id)->max('sort')) + 1;
        });
    }

    /**
     * The tag's ESN colour on the website: by its place in the order.
     */
    public function colour(): string
    {
        return self::COLOURS[max(0, $this->sort - 1) % count(self::COLOURS)];
    }

    /**
     * @return BelongsTo<ContentCollection, $this>
     */
    public function collection(): BelongsTo
    {
        return $this->belongsTo(ContentCollection::class, 'collection_id');
    }

    /**
     * @return BelongsToMany<CollectionEntry, $this>
     */
    public function entries(): BelongsToMany
    {
        return $this->belongsToMany(CollectionEntry::class, 'collection_entry_tag');
    }
}

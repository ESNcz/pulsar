<?php

namespace App\Models;

use App\Enums\CollectionOrder;
use App\Enums\PageStatus;
use App\Models\Concerns\HasBlocks;
use App\Models\Concerns\HasPublishStatus;
use App\Models\Concerns\RecordsActivity;
use App\Support\Seo\PageSeo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * One item of a collection (a partner, a news article …), built from page blocks, with its own page at
 * /{collection prefix}/{slug}.
 *
 * @property int $id
 * @property int $collection_id
 * @property string $title
 * @property string $slug
 * @property PageStatus $status
 * @property int|null $image_id
 * @property string|null $summary plain text for lists and search results; empty = the start of the text
 * @property Carbon|null $date only used by collections ordered by date
 * @property int $sort
 * @property-read ContentCollection $collection
 * @property-read Media|null $image
 */
class CollectionEntry extends Model
{
    use HasBlocks;
    use HasPublishStatus;
    use RecordsActivity;

    protected $fillable = ['collection_id', 'title', 'show_title', 'slug', 'status', 'image_id', 'summary', 'date', 'content', 'seo', 'sort'];

    protected $attributes = [
        'status' => 'draft',
        'show_title' => true,
    ];

    protected static function booted(): void
    {
        static::creating(function (self $entry): void {
            $siblings = static::query()->where('collection_id', $entry->collection_id);

            // New items go to the end of the order.
            $entry->sort = $entry->sort ?: ((int) (clone $siblings)->max('sort')) + 1;

            if (blank($entry->slug)) {
                $base = Str::slug($entry->title) ?: 'entry';
                $entry->slug = $base;

                for ($number = 2; (clone $siblings)->where('slug', $entry->slug)->exists(); $number++) {
                    $entry->slug = $base.'-'.$number;
                }
            }
        });
    }

    protected function casts(): array
    {
        return [
            'date' => 'date',
        ];
    }

    /**
     * By hand, by date with the newest first (entries without a date last), or by title from A to Z.
     *
     * @param  Builder<static>  $query
     */
    public function scopeInOrderOf(Builder $query, ContentCollection $collection): void
    {
        match ($collection->order_by) {
            CollectionOrder::Manual => $query->orderBy('sort')->orderBy('id'),
            CollectionOrder::Date => $query
                ->orderByRaw('case when '.$query->getGrammar()->wrap('date').' is null then 1 else 0 end')
                ->orderByDesc('date')
                ->orderByDesc('id'),
            // lower(): some databases would put "acme" after "Zalando".
            CollectionOrder::Title => $query
                ->orderByRaw('lower('.$query->getGrammar()->wrap('title').')')
                ->orderBy('id'),
        };
    }

    /**
     * @return BelongsTo<ContentCollection, $this>
     */
    public function collection(): BelongsTo
    {
        return $this->belongsTo(ContentCollection::class, 'collection_id');
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function image(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'image_id');
    }

    /**
     * @return BelongsToMany<CollectionTag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(CollectionTag::class, 'collection_entry_tag')->orderBy('sort');
    }

    /**
     * The date as visitors read it, e.g. "22 December 2026"; only in collections ordered by date.
     */
    public function displayDate(): ?string
    {
        return $this->collection->isByDate() ? $this->date?->format('j F Y') : null;
    }

    /**
     * Plain text for lists: the summary, else the start of the text.
     */
    public function excerpt(int $length = PageSeo::DESCRIPTION_LENGTH): ?string
    {
        return filled($this->summary)
            ? Str::limit(Str::squish($this->summary), $length, '…', preserveWords: true)
            : PageSeo::excerpt($this->contentHtml(), $length);
    }

    /**
     * The entry's path on this site, e.g. "partners/time-travels".
     */
    public function path(): string
    {
        return $this->collection->prefix.'/'.$this->slug;
    }

    /**
     * The entry's page for visitors.
     */
    public function url(): string
    {
        return url($this->path());
    }
}

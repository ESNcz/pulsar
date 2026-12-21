<?php

namespace App\Models;

use App\Enums\PageStatus;
use App\Models\Concerns\HasPublishStatus;
use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

/**
 * A partner (company, discount, sponsor) with a logo from the media library and links, and its own page at
 * /partners/{slug}.
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property PageStatus $status
 * @property int|null $logo_id
 * @property string|null $description
 * @property list<array{label: string, url: string}>|null $links
 * @property int $sort
 */
class Partner extends Model
{
    use HasPublishStatus;
    use RecordsActivity;

    protected $fillable = ['name', 'slug', 'status', 'logo_id', 'description', 'links', 'sort'];

    protected static function booted(): void
    {
        // New items go to the end of the order.
        static::creating(function (self $model): void {
            $model->sort = $model->sort ?: ((int) static::query()->max('sort')) + 1;
            $model->slug = filled($model->slug) ? $model->slug : self::uniqueSlug($model->name);
        });
    }

    protected function casts(): array
    {
        return [
            'links' => 'array',
        ];
    }

    /**
     * A free slug from the name: "time-travels", or "time-travels-2" when taken.
     */
    public static function uniqueSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'partner';
        $slug = $base;

        for ($number = 2; static::query()->where('slug', $slug)->when($ignoreId, fn ($query) => $query->whereKeyNot($ignoreId))->exists(); $number++) {
            $slug = $base.'-'.$number;
        }

        return $slug;
    }

    /**
     * The partner's page for visitors.
     */
    public function url(): string
    {
        return route('partner', $this->slug);
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_id');
    }

    /**
     * @return BelongsToMany<PartnerCategory, $this>
     */
    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(PartnerCategory::class);
    }
}

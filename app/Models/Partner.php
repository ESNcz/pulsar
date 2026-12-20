<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A partner (company, discount, sponsor) with a logo from the media library and links.
 *
 * @property int $id
 * @property string $name
 * @property int|null $logo_id
 * @property string|null $description
 * @property list<array{label: string, url: string}>|null $links
 * @property int $sort
 */
class Partner extends Model
{
    use RecordsActivity;

    protected $fillable = ['name', 'logo_id', 'description', 'links', 'sort'];

    protected static function booted(): void
    {
        // New items go to the end of the order.
        static::creating(function (self $model): void {
            $model->sort = $model->sort ?: ((int) static::query()->max('sort')) + 1;
        });
    }

    protected function casts(): array
    {
        return [
            'links' => 'array',
        ];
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

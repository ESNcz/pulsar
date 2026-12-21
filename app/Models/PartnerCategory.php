<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * A group of partners, e.g. "Main partners" or "Local discounts".
 *
 * @property int $id
 * @property string $name
 * @property int $sort
 */
class PartnerCategory extends Model
{
    use RecordsActivity;

    protected $fillable = ['name', 'sort'];

    protected static function booted(): void
    {
        // New items go to the end of the order.
        static::creating(function (self $model): void {
            $model->sort = $model->sort ?: ((int) static::query()->max('sort')) + 1;
        });
    }

    /** ESN colours given to the categories in their order (x-site.badge colours). */
    public const array COLOURS = ['green', 'cyan', 'magenta', 'orange', 'dark-blue'];

    /**
     * The category's ESN colour on the website (category bar of partner cards, badges): by its place in the order.
     */
    public function colour(): string
    {
        return self::COLOURS[max(0, $this->sort - 1) % count(self::COLOURS)];
    }

    /**
     * @return BelongsToMany<Partner, $this>
     */
    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(Partner::class);
    }
}

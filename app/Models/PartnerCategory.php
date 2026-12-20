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

    /**
     * @return BelongsToMany<Partner, $this>
     */
    public function partners(): BelongsToMany
    {
        return $this->belongsToMany(Partner::class);
    }
}

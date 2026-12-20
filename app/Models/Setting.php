<?php

namespace App\Models;

use App\Models\Concerns\RecordsActivity;
use Illuminate\Database\Eloquent\Model;

/**
 * One site-wide setting (key → JSON value). Read through App\Support\SiteSettings.
 *
 * @property string $key
 * @property mixed $value
 */
class Setting extends Model
{
    use RecordsActivity;

    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }
}

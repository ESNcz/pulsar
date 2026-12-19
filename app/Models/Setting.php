<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One site-wide setting (key → JSON value). Read through App\Support\SiteSettings.
 *
 * @property string $key
 * @property mixed $value
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }
}

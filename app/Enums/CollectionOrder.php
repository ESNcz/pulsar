<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * How the entries of a collection are ordered, in the admin and on the website.
 */
enum CollectionOrder: string implements HasLabel
{
    case Manual = 'manual';
    case Date = 'date';
    case Title = 'title';

    public function getLabel(): string
    {
        return match ($this) {
            self::Manual => 'By hand (drag and drop)',
            self::Date => 'By date, newest first',
            self::Title => 'Alphabetically',
        };
    }
}

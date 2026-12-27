<?php

namespace App\Filament\Forms;

use App\Enums\PageStatus;
use Filament\Forms\Components\Toggle;
use Illuminate\Database\Eloquent\Model;

/**
 * The "status" column (draft/published) as an on/off switch – pages and collection entries (App\Models\Concerns\HasPublishStatus).
 */
class PublishedToggle
{
    public static function make(): Toggle
    {
        return Toggle::make('status')
            ->label('Published')
            ->default(false)
            // Toggle casts to boolean before any hook ('draft' would become true), so read the record itself.
            ->afterStateHydrated(fn (Toggle $component, ?Model $record) => $component->state($record?->getAttribute('status') === PageStatus::Published))
            ->dehydrateStateUsing(fn (bool $state): PageStatus => $state ? PageStatus::Published : PageStatus::Draft)
            ->afterLabel(Info::make('Off = draft: hidden from visitors; logged-in admins can preview it.'));
    }
}

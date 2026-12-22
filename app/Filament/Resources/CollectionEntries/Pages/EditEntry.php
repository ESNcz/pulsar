<?php

namespace App\Filament\Resources\CollectionEntries\Pages;

use App\Filament\Concerns\HasStickyActionBar;
use App\Filament\Resources\CollectionEntries\CollectionEntryResource;
use App\Models\CollectionEntry;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read CollectionEntry $record
 */
class EditEntry extends EditRecord
{
    use HasStickyActionBar;
    use InCollection;

    protected static string $resource = CollectionEntryResource::class;

    protected function getMoreActions(): array
    {
        return [
            Action::make('openOnSite')
                ->label(fn (): string => $this->record->viewLabel())
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->url(fn (): string => $this->record->url(), shouldOpenInNewTab: true),
            DeleteAction::make(),
        ];
    }
}

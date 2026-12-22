<?php

namespace App\Filament\Resources\Collections\Pages;

use App\Filament\Concerns\HasStickyActionBar;
use App\Filament\Resources\CollectionEntries\CollectionEntryResource;
use App\Filament\Resources\Collections\CollectionResource;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

class EditCollection extends EditRecord
{
    use HasStickyActionBar;

    protected static string $resource = CollectionResource::class;

    protected function getMoreActions(): array
    {
        return [
            Action::make('entries')
                ->icon(Heroicon::OutlinedRectangleStack)
                ->url(fn (): string => CollectionEntryResource::getUrl('index', ['collection' => $this->getRecord()])),
            DeleteAction::make(),
        ];
    }
}

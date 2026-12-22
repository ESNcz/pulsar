<?php

namespace App\Filament\Resources\CollectionEntries\Pages;

use App\Enums\CollectionOrder;
use App\Filament\Resources\CollectionEntries\CollectionEntryResource;
use App\Filament\Resources\Collections\CollectionResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListEntries extends ListRecords
{
    use InCollection;

    protected static string $resource = CollectionEntryResource::class;

    protected static ?string $breadcrumb = 'Entries';

    public function getTitle(): string
    {
        return $this->getCollection()->name;
    }

    /**
     * Says how the entries are ordered, as they can only be dragged when ordered by hand.
     */
    public function getSubheading(): string
    {
        return match ($this->getCollection()->order_by) {
            CollectionOrder::Manual => 'Ordered by hand: use "Change order" to drag entries into place.',
            CollectionOrder::Date => 'Ordered by date, newest first. To order by hand, change it in "Tags and settings".',
            CollectionOrder::Title => 'Ordered alphabetically. To order by hand, change it in "Tags and settings".',
        };
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('collection')
                ->label('Tags and settings')
                ->icon(Heroicon::OutlinedCog6Tooth)
                ->color('gray')
                ->url(CollectionResource::getUrl('edit', ['record' => $this->getCollection()])),
            CreateAction::make(),
        ];
    }
}

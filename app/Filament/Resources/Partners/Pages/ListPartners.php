<?php

namespace App\Filament\Resources\Partners\Pages;

use App\Filament\Resources\PartnerCategories\PartnerCategoryResource;
use App\Filament\Resources\Partners\PartnerResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Support\Icons\Heroicon;

class ListPartners extends ListRecords
{
    protected static string $resource = PartnerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // Categories belong to the partners: reachable from here, not only from the menu.
            Action::make('categories')
                ->label('Categories')
                ->icon(Heroicon::OutlinedTag)
                ->color('gray')
                ->url(PartnerCategoryResource::getUrl()),
            CreateAction::make(),
        ];
    }
}

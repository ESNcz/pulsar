<?php

namespace App\Filament\Resources\PartnerCategories\Pages;

use App\Filament\Resources\PartnerCategories\PartnerCategoryResource;
use App\Filament\Resources\Partners\PartnerResource;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;

class ManagePartnerCategories extends ManageRecords
{
    protected static string $resource = PartnerCategoryResource::class;

    /**
     * "Partners > Categories": the categories page sits under the partners.
     *
     * @return array<string, string>
     */
    public function getBreadcrumbs(): array
    {
        return [
            PartnerResource::getUrl() => 'Partners',
            'Categories',
        ];
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('partners')
                ->label('Partners')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(PartnerResource::getUrl()),
            CreateAction::make(),
        ];
    }
}

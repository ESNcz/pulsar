<?php

namespace App\Filament\Resources\PartnerCategories\Pages;

use App\Filament\Resources\PartnerCategories\PartnerCategoryResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManagePartnerCategories extends ManageRecords
{
    protected static string $resource = PartnerCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}

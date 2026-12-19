<?php

namespace App\Filament\Resources\Partners\Pages;

use App\Filament\Concerns\HasStickyActionBar;
use App\Filament\Resources\Partners\PartnerResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPartner extends EditRecord
{
    use HasStickyActionBar;

    protected static string $resource = PartnerResource::class;

    protected function getMoreActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

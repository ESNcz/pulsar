<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Concerns\HasStickyActionBar;
use App\Filament\Resources\Pages\PageResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditPage extends EditRecord
{
    use HasStickyActionBar;

    protected static string $resource = PageResource::class;

    protected function getMoreActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}

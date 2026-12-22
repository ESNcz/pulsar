<?php

namespace App\Filament\Resources\CollectionEntries\Pages;

use App\Filament\Concerns\HasStickyActionBar;
use App\Filament\Resources\CollectionEntries\CollectionEntryResource;
use Filament\Resources\Pages\CreateRecord;

class CreateEntry extends CreateRecord
{
    use HasStickyActionBar;
    use InCollection;

    protected static string $resource = CollectionEntryResource::class;
}

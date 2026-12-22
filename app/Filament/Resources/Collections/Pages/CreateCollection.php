<?php

namespace App\Filament\Resources\Collections\Pages;

use App\Filament\Concerns\HasStickyActionBar;
use App\Filament\Resources\CollectionEntries\CollectionEntryResource;
use App\Filament\Resources\Collections\CollectionResource;
use Filament\Resources\Pages\CreateRecord;

class CreateCollection extends CreateRecord
{
    use HasStickyActionBar;

    protected static string $resource = CollectionResource::class;

    protected static bool $canCreateAnother = false;

    /**
     * On to the new collection's (empty) list of entries.
     */
    protected function getRedirectUrl(): string
    {
        return CollectionEntryResource::getUrl('index', ['collection' => $this->getRecord()]);
    }
}

<?php

namespace App\Filament\Resources\CollectionEntries\Pages;

use App\Filament\Resources\CollectionEntries\CollectionEntryResource;
use App\Models\ContentCollection;
use LogicException;

/**
 * The entry pages know their collection from the address (/admin/collections/{collection}/entries/…).
 */
trait InCollection
{
    public function getCollection(): ContentCollection
    {
        $collection = $this->getParentRecord();

        return $collection instanceof ContentCollection ? $collection : throw new LogicException('Entries are always opened in a collection.');
    }

    /**
     * "Partners > …": the collection's name leads to its entries.
     *
     * @return array<string, string>
     */
    public function getResourceBreadcrumbs(): array
    {
        return [
            CollectionEntryResource::getUrl('index', ['collection' => $this->getCollection()]) => $this->getCollection()->name,
        ];
    }
}

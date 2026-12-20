<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Concerns\HasStickyActionBar;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Support\Navigation\PageNavigation;
use Filament\Resources\Pages\CreateRecord;

/**
 * @property-read Page $record
 */
class CreatePage extends CreateRecord
{
    use HasStickyActionBar;

    protected static string $resource = PageResource::class;

    protected function afterCreate(): void
    {
        PageNavigation::save($this->record, $this->form->getRawState()['navigation'] ?? []);
    }
}

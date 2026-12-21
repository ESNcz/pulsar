<?php

namespace App\Filament\Resources\Pages\Pages;

use App\Filament\Concerns\HasStickyActionBar;
use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use App\Support\Navigation\PageNavigation;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Page $record
 */
class EditPage extends EditRecord
{
    use HasStickyActionBar;

    protected static string $resource = PageResource::class;

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeFill(array $data): array
    {
        return [...$data, 'navigation' => PageNavigation::state($this->record)];
    }

    protected function afterSave(): void
    {
        PageNavigation::save($this->record, $this->form->getRawState()['navigation'] ?? []);
        $this->record->unsetRelation('menuLink');
    }

    protected function getMoreActions(): array
    {
        return [
            Action::make('openOnSite')
                ->label(fn (): string => $this->record->viewLabel())
                ->icon(Heroicon::OutlinedArrowTopRightOnSquare)
                ->url(fn (): string => $this->record->url(), shouldOpenInNewTab: true),
            DeleteAction::make(),
        ];
    }
}

<?php

namespace App\Filament\Resources\Partners\Pages;

use App\Filament\Concerns\HasStickyActionBar;
use App\Filament\Resources\Partners\PartnerResource;
use App\Models\Partner;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;

/**
 * @property-read Partner $record
 */
class EditPartner extends EditRecord
{
    use HasStickyActionBar;

    protected static string $resource = PartnerResource::class;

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

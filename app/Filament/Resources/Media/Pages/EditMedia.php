<?php

namespace App\Filament\Resources\Media\Pages;

use App\Filament\Concerns\HasStickyActionBar;
use App\Models\Media;
use Awcodes\Curator\Facades\Curator;
use Awcodes\Curator\Resources\Media\Pages\EditMedia as CuratorEditMedia;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Support\Icons\Heroicon;

/**
 * Curator's edit page with its header buttons moved into the sticky action bar.
 */
class EditMedia extends CuratorEditMedia
{
    use HasStickyActionBar;

    protected function getMoreActions(): array
    {
        $record = $this->getRecord();

        return [
            Action::make('preview')
                ->label(trans('curator::views.panel.view'))
                ->icon(Heroicon::ArrowTopRightOnSquare)
                ->url($record instanceof Media ? $record->url : null, shouldOpenInNewTab: true),
            Curator::configureDeleteAction(DeleteAction::make()),
        ];
    }
}

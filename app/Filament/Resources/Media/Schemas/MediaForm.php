<?php

namespace App\Filament\Resources\Media\Schemas;

use App\Models\Media;
use Awcodes\Curator\Resources\Media\Schemas\MediaForm as CuratorMediaForm;
use Filament\Forms\Components\Select;
use Filament\Support\Icons\Heroicon;

/**
 * Curator's media form plus the item's folder ("Location", as in Strapi).
 */
class MediaForm extends CuratorMediaForm
{
    public static function getAdditionalInformationFormSchema(): array
    {
        return [
            static::getFolderField(),
            ...parent::getAdditionalInformationFormSchema(),
        ];
    }

    public static function getFolderField(): Select
    {
        return Select::make('folder')
            ->label('Location')
            ->hintIcon(Heroicon::InformationCircle, tooltip: 'The folder this file is sorted into. Only for finding it in the library – its URL never changes.')
            ->placeholder('Media Library (no folder)')
            ->options(fn (): array => array_combine(Media::folders(), Media::folders()))
            ->searchable();
    }
}

<?php

namespace App\Filament\Resources\Media\Schemas;

use App\Models\Media;
use Awcodes\Curator\Resources\Media\Schemas\MediaForm as CuratorMediaForm;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Curator's media form plus the item's folder ("Location", as in Strapi) in its own section and a tab for the focus point of photos.
 */
class MediaForm extends CuratorMediaForm
{
    public static function configure(Schema $schema): Schema
    {
        parent::configure($schema);

        // Curator has no hooks for its tabs (Preview, Replace) and sections, so the finished form is changed.
        foreach ($schema->getComponents(withHidden: true) as $group) {
            foreach ($group instanceof Group ? (array) $group->getDefaultChildComponents() : [] as $component) {
                if ($component instanceof Tabs) {
                    $tabs = (array) $component->getDefaultChildComponents();
                    array_splice($tabs, 1, 0, [static::getFocusPointTab()]);
                    $component->tabs($tabs);
                }

                if ($component instanceof Section && $component->getHeading() === trans('curator::forms.sections.meta')) {
                    $group->schema([
                        static::getFolderSection(),
                        $component->schema(parent::getAdditionalInformationFormSchema()),
                    ]);
                }
            }
        }

        return $schema;
    }

    /**
     * Also the edit window of the media picker, which has no sections: there the folder comes first.
     */
    public static function getAdditionalInformationFormSchema(): array
    {
        return [
            static::getFolderField(),
            ...parent::getAdditionalInformationFormSchema(),
        ];
    }

    public static function getFocusPointTab(): Tab
    {
        return Tab::make('Focus point')
            ->visible(fn (mixed $record): bool => $record instanceof Media && is_media_resizable((string) $record->ext))
            ->schema([
                Text::make('Click the most important spot, e.g. a face, or drag the marker there. It stays visible where the website cuts the photo to a shape, such as portraits.'),
                ViewField::make('focus_point')
                    ->hiddenLabel()
                    ->view('filament.media.focus-point')
                    ->rule('regex:/^(100|\d{1,2}),(100|\d{1,2})$/'),
            ]);
    }

    public static function getFolderSection(): Section
    {
        return Section::make('Location')
            ->description('The folder this file is sorted into. Only for finding it in the library; its URL never changes.')
            ->schema([static::getFolderField()->hiddenLabel()->hintIcon(null)]);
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

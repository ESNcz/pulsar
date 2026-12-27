<?php

namespace App\Filament\Resources\Media\Schemas;

use App\Models\Media;
use Awcodes\Curator\Resources\Media\Schemas\MediaForm as CuratorMediaForm;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ViewField;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

/**
 * Curator's media form plus the item's folder ("Location", as in Strapi) in its own section and a tab for the focus point of photos.
 */
class MediaForm extends CuratorMediaForm
{
    private const string FOLDER_HELP = 'The folder this file is sorted into. Only for finding it in the library; its URL never changes.';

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
                        $component->schema(static::getTextFields()),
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
            ...static::getTextFields(),
        ];
    }

    /**
     * Curator's name, alternative text and title. Its caption and description are left out, as the website never shows
     * them (the Image block has its own caption); the columns and what was typed there before stay.
     *
     * @return list<Field>
     */
    public static function getTextFields(): array
    {
        $fields = [];

        foreach (parent::getAdditionalInformationFormSchema() as $field) {
            if (! $field instanceof Field || in_array($field->getName(), ['caption', 'description'], true)) {
                continue;
            }

            $fields[] = match ($field->getName()) {
                'alt' => $field->label('Alternative text')->hint(null)
                    ->afterLabel(self::info('Describe what is in the photo, for people who cannot see it. Leave empty if it is only decoration.')),
                'title' => $field->label('Internal title')
                    ->afterLabel(self::info('Only for finding the file in the library; visitors never see it.')),
                default => $field,
            };
        }

        return $fields;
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
        // Sections have no place right after their heading, so the "i" is part of it.
        return Section::make(new HtmlString('Location &nbsp;'.view('filament.info', ['text' => self::FOLDER_HELP])->render()))
            ->schema([static::getFolderField()->hiddenLabel()->afterLabel(null)]);
    }

    /**
     * An "i" right after a label that explains the field on hover, click or keyboard focus.
     */
    private static function info(string $text): Schema
    {
        return Schema::start([View::make('filament.info')->viewData(['text' => $text])]);
    }

    public static function getFolderField(): Select
    {
        return Select::make('folder')
            ->label('Location')
            ->afterLabel(self::info(self::FOLDER_HELP))
            ->placeholder('Media Library (no folder)')
            ->options(fn (): array => array_combine(Media::folders(), Media::folders()))
            ->searchable();
    }
}

<?php

namespace App\Filament\Resources\Partners\Schemas;

use App\Filament\Forms\PublishedToggle;
use App\Filament\Resources\PartnerCategories\PartnerCategoryResource;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Illuminate\Support\Str;

class PartnerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Partner')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            // Fill the URL from the name until someone edits it by hand.
                            ->afterStateUpdated(function (string $operation, Get $get, Set $set, ?string $old, ?string $state): void {
                                if ($operation === 'create' && ($get('slug') ?? '') === Str::slug((string) $old)) {
                                    $set('slug', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('slug')
                            ->label('URL')
                            ->prefix('/partners/')
                            ->required()
                            ->maxLength(255)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->unique(ignoreRecord: true)
                            ->validationMessages([
                                'regex' => 'Use lowercase letters, numbers and dashes only (e.g. "time-travels").',
                                'unique' => 'Another partner already uses this address.',
                            ])
                            ->hintIcon(Heroicon::InformationCircle, tooltip: 'The address of the partner\'s page. Filled from the name; changing it later breaks links shared before.'),
                        RichEditor::make('description')
                            ->toolbarButtons([
                                ['bold', 'italic', 'underline', 'link'],
                                ['bulletList', 'orderedList'],
                                ['undo', 'redo'],
                            ]),
                        self::linksField(),
                    ])
                    ->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make('Status')
                        ->schema([PublishedToggle::make()]),
                    Section::make('Logo')
                        ->key('logo')
                        ->afterHeader([self::logoMenu()])
                        ->schema([
                            CuratorPicker::make('logo_id')
                                ->relationship('logo', 'id')
                                ->hiddenLabel()
                                ->acceptedFileTypes(['image/*'])
                                ->helperText('Picked from or uploaded to the media library.'),
                        ]),
                    Section::make(fn (): HtmlString => self::headingWithInfo('Categories', 'A partner can be in several categories. Manage the list under Partners → Categories, or add one here with "+".'))
                        ->schema([
                            Select::make('categories')
                                ->hiddenLabel()
                                ->multiple()
                                ->relationship('categories', 'name', fn ($query) => $query->orderBy('sort'))
                                ->preload()
                                ->createOptionForm([PartnerCategoryResource::nameField()])
                                ->placeholder('Pick one or more'),
                        ]),
                ])->columnSpan(['lg' => 1]),
            ])
            ->columns(['lg' => 3]);
    }

    /**
     * "⋮" menu next to the Logo heading: replace the file (Curator's media modal) or remove it.
     */
    private static function logoMenu(): ActionGroup
    {
        return ActionGroup::make([
            Action::make('replaceLogo')
                ->label('Replace')
                ->icon(Heroicon::ArrowPath)
                // Opens the picker's own media modal.
                ->alpineClickHandler(fn (Section $component): string => '$wire.mountAction(\'launchPanel\', {}, { schemaComponent: '.Js::from(self::logoPicker($component)?->getKey()).' })'),
            Action::make('removeLogo')
                ->label('Remove')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->action(fn (Set $set): mixed => $set('logo_id', null)),
        ])
            ->label('Logo options')
            ->icon(Heroicon::EllipsisVertical)
            ->color('gray')
            ->visible(fn (Get $get): bool => filled($get('logo_id')));
    }

    private static function logoPicker(Section $section): ?CuratorPicker
    {
        $picker = $section->getChildSchema()?->getComponent(fn (mixed $component): bool => $component instanceof CuratorPicker);

        return $picker instanceof CuratorPicker ? $picker : null;
    }

    /**
     * A section heading with the small "i" tooltip right after it.
     */
    private static function headingWithInfo(string $heading, string $info): HtmlString
    {
        return new HtmlString(e($heading).' '.view('filament.info', ['text' => $info])->render());
    }

    private static function linksField(): Repeater
    {
        return Repeater::make('links')
            ->table([
                TableColumn::make('Label')->markAsRequired(),
                TableColumn::make('URL')->markAsRequired(),
            ])
            ->schema([
                TextInput::make('label')
                    ->required()
                    ->maxLength(100)
                    ->placeholder('Website'),
                TextInput::make('url')
                    ->required()
                    ->url()
                    ->maxLength(2048)
                    ->placeholder('https://'),
            ])
            ->defaultItems(0)
            ->addActionLabel('Add a link')
            ->hintIcon(Heroicon::InformationCircle, tooltip: 'Website, discount page, Instagram… Drag to change the order.');
    }
}

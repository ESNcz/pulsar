<?php

namespace App\Filament\Resources\CollectionEntries\Schemas;

use App\Filament\Blocks\PageBlocks;
use App\Filament\Forms\Info;
use App\Filament\Forms\PublishedToggle;
use App\Filament\Resources\CollectionEntries\Pages\CreateEntry;
use App\Filament\Resources\CollectionEntries\Pages\EditEntry;
use App\Filament\Resources\Pages\Schemas\PageForm;
use App\Models\CollectionTag;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Js;
use Illuminate\Validation\Rules\Unique;

/**
 * An entry of a collection: like a page (title, blocks, status, SEO), plus image, summary, tags and date.
 */
class EntryForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Content')
                    ->schema([
                        PageForm::titleField(),
                        PageForm::showTitleToggle(),
                        Textarea::make('summary')
                            ->rows(2)
                            ->autosize()
                            ->afterLabel(Info::make(fn (CreateEntry|EditEntry $livewire): string => ($livewire->getCollection()->layout->showsSummary()
                                ? 'Optional: shown in full at the top of the page; lists and search results show its start.'
                                : 'Optional: for lists and search results, which show its start; not on the entry\'s page.')
                                .' Empty: they show the start of the text.')),
                        PageBlocks::field(),
                    ])
                    ->columnSpan(['lg' => 2]),
                Group::make([
                    Section::make('Publishing')
                        ->schema([
                            PublishedToggle::make(),
                            self::slugField(),
                            DatePicker::make('date')
                                ->default(fn (): string => today()->toDateString())
                                ->required()
                                ->visible(fn (CreateEntry|EditEntry $livewire): bool => $livewire->getCollection()->isByDate())
                                ->afterLabel(Info::make('Shown on the website; the newest entry comes first. It does not schedule publishing.')),
                        ]),
                    Section::make(fn (CreateEntry|EditEntry $livewire): HtmlString => Info::heading('Image', $livewire->getCollection()->layout->showsImage()
                        ? 'A logo, portrait or photo from the media library, for lists and the top of the page.'
                        : 'A photo from the media library, for lists and sharing. To show it on the page too, add an Image block.'))
                        ->key('image')
                        ->afterHeader([self::imageMenu()])
                        ->schema([
                            CuratorPicker::make('image_id')
                                ->relationship('image', 'id')
                                ->hiddenLabel()
                                ->acceptedFileTypes(['image/*']),
                        ]),
                    Section::make(Info::heading('Tags', 'Optional. Add one with "+"; rename and order them in the collection\'s "Tags and settings".'))
                        ->schema([self::tagsField()]),
                    PageForm::seoSection(),
                ])->columnSpan(['lg' => 1]),
            ])
            ->columns(['lg' => 3]);
    }

    private static function slugField(): TextInput
    {
        return TextInput::make('slug')
            ->label('URL')
            ->prefix(fn (CreateEntry|EditEntry $livewire): string => '/'.$livewire->getCollection()->prefix.'/')
            ->required()
            ->maxLength(255)
            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
            ->unique(ignoreRecord: true, modifyRuleUsing: fn (Unique $rule, CreateEntry|EditEntry $livewire): Unique => $rule->where('collection_id', $livewire->getCollection()->id))
            ->validationMessages([
                'regex' => 'Use lowercase letters, numbers and dashes only (e.g. "time-travels").',
                'unique' => 'Another entry of this collection already uses this address.',
            ])
            ->afterLabel(Info::make('The address of the entry\'s page. Filled from the title; changing it later breaks links shared before.'));
    }

    private static function tagsField(): Select
    {
        return Select::make('tags')
            ->hiddenLabel()
            ->multiple()
            ->relationship('tags', 'name', fn (Builder $query, CreateEntry|EditEntry $livewire) => $query->where('collection_tags.collection_id', $livewire->getCollection()->id))
            ->preload()
            ->createOptionForm([
                TextInput::make('name')
                    ->required()
                    ->maxLength(100)
                    ->unique(CollectionTag::class, 'name', modifyRuleUsing: fn (Unique $rule, CreateEntry|EditEntry $livewire): Unique => $rule->where('collection_id', $livewire->getCollection()->id)),
            ])
            ->createOptionUsing(fn (array $data, CreateEntry|EditEntry $livewire): int => $livewire->getCollection()->tags()->create($data)->id)
            ->placeholder('Pick one or more');
    }

    /**
     * "⋮" menu next to the Image heading: replace the file (Curator's media modal) or remove it.
     */
    private static function imageMenu(): ActionGroup
    {
        return ActionGroup::make([
            Action::make('replaceImage')
                ->label('Replace')
                ->icon(Heroicon::ArrowPath)
                // Opens the picker's own media modal.
                ->alpineClickHandler(fn (Section $component): string => '$wire.mountAction(\'launchPanel\', {}, { schemaComponent: '.Js::from(self::imagePicker($component)?->getKey()).' })'),
            Action::make('removeImage')
                ->label('Remove')
                ->icon(Heroicon::OutlinedTrash)
                ->color('danger')
                ->action(fn (Set $set): mixed => $set('image_id', null)),
        ])
            ->label('Image options')
            ->icon(Heroicon::EllipsisVertical)
            ->color('gray')
            ->visible(fn (Get $get): bool => filled($get('image_id')));
    }

    private static function imagePicker(Section $section): ?CuratorPicker
    {
        $picker = $section->getChildSchema()?->getComponent(fn (mixed $component): bool => $component instanceof CuratorPicker);

        return $picker instanceof CuratorPicker ? $picker : null;
    }
}

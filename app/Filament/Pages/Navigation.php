<?php

namespace App\Filament\Pages;

use App\Enums\PageStatus;
use App\Filament\Forms\Info;
use App\Models\MenuLink;
use App\Models\Page as ContentPage;
use App\Support\Navigation\Homepage;
use App\Support\Navigation\MenuTree;
use BackedEnum;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\EmbeddedTable;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Settings → Navigation: the homepage, an overview of the site navigation and its links (to a page of the site or to
 * an external URL). Pages can also add their own link on their form.
 *
 * @property-read Schema $form
 */
class Navigation extends Page implements HasTable
{
    use InteractsWithTable;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 2;

    protected static ?string $slug = 'settings/navigation';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->form->fill(['homepage_id' => Homepage::current()->id()]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('homepage_id')
                    ->label('Homepage')
                    ->options(fn (): array => ContentPage::query()->published()->orderBy('title')->pluck('title', 'id')->all())
                    ->searchable()
                    ->placeholder('No homepage yet')
                    ->live()
                    // Saved as soon as it is chosen – no save button.
                    ->afterStateUpdated(fn (?string $state) => $this->saveHomepage($state))
                    ->afterLabel(Info::make('The published page visitors see at the start page of the site (/). It cannot be unpublished or deleted while it is the homepage.')),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Homepage')
                ->schema([EmbeddedSchema::make('form')]),
            Section::make('Navigation')
                ->description('What visitors see, in order. Links to draft pages are struck through – visitors see the links under them in their place.')
                ->schema([
                    View::make('filament.navigation-overview')
                        ->viewData(fn (): array => ['items' => MenuTree::build(withHidden: true)]),
                ]),
            Section::make('Links')
                ->description('Each link leads to a page of the site or to an external URL. A page can also add its own link in its "Navigation" section.')
                ->schema([EmbeddedTable::make()]),
        ]);
    }

    public function saveHomepage(?string $id): void
    {
        $page = blank($id) ? null : ContentPage::query()->published()->find($id);
        Homepage::current()->set($page);

        Notification::make()->success()->title($page ? "\"{$page->title}\" is now the homepage" : 'No homepage')->send();
    }

    public function table(Table $table): Table
    {
        return $table
            ->query(MenuLink::query()->with(['page', 'parent.page']))
            ->columns([
                TextColumn::make('label')
                    ->state(fn (MenuLink $record): string => $record->title)
                    ->description(fn (MenuLink $record): string => $record->isExternal() ? (string) $record->url : 'Page: /'.$record->page?->slug)
                    ->searchable(['label', 'url']),
                TextColumn::make('parent')
                    ->state(fn (MenuLink $record): ?string => $record->parent?->title)
                    ->placeholder('Top level'),
                TextColumn::make('sort_order')
                    ->label('Order')
                    ->sortable(),
                IconColumn::make('new_tab')
                    ->label('New tab')
                    ->icon(fn (bool $state): ?Heroicon => $state ? Heroicon::OutlinedCheckCircle : null)
                    ->color('success'),
            ])
            ->defaultSort('sort_order')
            ->headerActions([
                CreateAction::make()
                    ->label('Add link')
                    ->modalHeading('Add link')
                    ->model(MenuLink::class)
                    ->schema(self::linkForm())
                    ->mutateDataUsing(self::keepOneTarget(...)),
            ])
            ->recordActions([
                EditAction::make()
                    ->modalHeading('Edit link')
                    ->schema(self::linkForm())
                    ->mutateDataUsing(self::keepOneTarget(...)),
                DeleteAction::make()
                    ->modalDescription('Links under this one move up a level.'),
            ])
            ->emptyStateHeading('No links yet')
            ->emptyStateDescription('Add a link here, or turn on "Show in navigation" on a page.');
    }

    /**
     * @return array<int, mixed>
     */
    private static function linkForm(): array
    {
        $isPage = fn (Get $get): bool => $get('target') !== 'url';

        return [
            ToggleButtons::make('target')
                ->label('Leads to')
                ->options(['page' => 'Internal page', 'url' => 'External URL'])
                ->icons(['page' => Heroicon::OutlinedDocumentText, 'url' => Heroicon::OutlinedGlobeAlt])
                ->inline()
                ->default('page')
                ->live()
                ->afterStateHydrated(fn (ToggleButtons $component, ?MenuLink $record) => $record && $component->state($record->isExternal() ? 'url' : 'page')),
            Select::make('page_id')
                ->label('Page')
                ->options(fn (?MenuLink $record): array => ContentPage::query()
                    ->whereDoesntHave('menuLink', fn ($query) => $query->whereKeyNot($record->id ?? 0))
                    ->orderBy('title')
                    ->get(['id', 'title', 'status'])
                    ->mapWithKeys(fn (ContentPage $page): array => [$page->id => $page->title.($page->status === PageStatus::Published ? '' : ' (draft)')])
                    ->all())
                ->searchable()
                ->required($isPage)
                ->visible($isPage)
                ->afterLabel(Info::make('Pages already in the navigation are not listed.')),
            TextInput::make('url')
                ->label('URL')
                ->required(fn (Get $get): bool => ! $isPage($get))
                ->visible(fn (Get $get): bool => ! $isPage($get))
                ->maxLength(2048)
                ->regex('#^(https?://|mailto:|tel:)#i')
                ->validationMessages(['regex' => 'Start with https://, mailto: or tel:.'])
                ->placeholder('https://esncard.org'),
            TextInput::make('label')
                ->required(fn (Get $get): bool => ! $isPage($get))
                ->maxLength(255)
                ->placeholder(fn (Get $get): ?string => $isPage($get) ? 'The page title' : null),
            Toggle::make('new_tab')
                ->label('Open in a new tab'),
            Select::make('parent_id')
                ->label('Parent')
                ->placeholder('Top level')
                ->options(fn (?MenuLink $record): array => MenuTree::parentOptions(without: $record?->id)),
            TextInput::make('sort_order')
                ->label('Order')
                ->integer()
                ->default(0)
                ->minValue(-999)
                ->maxValue(999)
                ->required()
                ->afterLabel(Info::make('Among links with the same parent: lower first, equal numbers alphabetically.')),
        ];
    }

    /**
     * A link leads to a page or to a URL – the value of the other kind is dropped.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private static function keepOneTarget(array $data): array
    {
        $isPage = ($data['target'] ?? 'page') !== 'url';
        unset($data['target']);

        return [...$data, 'page_id' => $isPage ? ($data['page_id'] ?? null) : null, 'url' => $isPage ? null : ($data['url'] ?? null)];
    }
}

<?php

namespace App\Filament\Resources\Collections;

use App\Enums\CollectionOrder;
use App\Enums\EntryLayout;
use App\Filament\Forms\Info;
use App\Filament\Resources\CollectionEntries\CollectionEntryResource;
use App\Filament\Resources\Collections\Pages\CreateCollection;
use App\Filament\Resources\Collections\Pages\EditCollection;
use App\Filament\Resources\Collections\Pages\ListCollections;
use App\Models\ContentCollection;
use App\Models\Page;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Navigation\NavigationItem;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

use function Filament\Support\original_request;

/**
 * The collections themselves (name, address, order, tags). In the menu every collection has its own item that opens
 * its entries (CollectionEntryResource); this list is "Manage collections".
 */
class CollectionResource extends Resource
{
    protected static ?string $model = ContentCollection::class;

    protected static ?string $slug = 'collections';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|UnitEnum|null $navigationGroup = 'Collections';

    protected static ?string $navigationLabel = 'Manage collections';

    protected static ?string $modelLabel = 'collection';

    protected static ?string $recordTitleAttribute = 'name';

    /**
     * One item per collection by name, then "Manage collections".
     *
     * @return array<NavigationItem>
     */
    public static function getNavigationItems(): array
    {
        $entries = CollectionEntryResource::getRouteBaseName().'.*';
        $collections = ContentCollection::query()->orderBy('name')->get();

        return [
            ...$collections->values()->map(fn (ContentCollection $collection, int $index): NavigationItem => NavigationItem::make($collection->name)
                ->key('collection-'.$collection->id)
                ->group('Collections')
                ->icon(Heroicon::OutlinedRectangleStack)
                ->isActiveWhen(fn (): bool => original_request()->routeIs($entries)
                    && (string) original_request()->route('collection') === (string) $collection->id)
                ->sort($index + 1)
                ->url(CollectionEntryResource::getUrl('index', ['collection' => $collection])))->all(),
            NavigationItem::make('Manage collections')
                ->key(self::class)
                ->group('Collections')
                ->icon(self::$navigationIcon)
                ->isActiveWhen(fn (): bool => original_request()->routeIs(self::getRouteBaseName().'.*') && ! original_request()->routeIs($entries))
                ->sort($collections->count() + 1)
                ->url(self::getUrl()),
        ];
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Collection')
                    ->schema([
                        TextInput::make('name')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('Partners')
                            ->live(onBlur: true)
                            // Fill the prefix from the name until someone edits it by hand.
                            ->afterStateUpdated(function (string $operation, Get $get, Set $set, ?string $old, ?string $state): void {
                                if ($operation === 'create' && ($get('prefix') ?? '') === Str::slug((string) $old)) {
                                    $set('prefix', Str::slug((string) $state));
                                }
                            }),
                        TextInput::make('prefix')
                            ->label('URL prefix')
                            ->prefix('/')
                            ->placeholder('partners')
                            ->required()
                            ->maxLength(100)
                            ->regex('/^[a-z0-9]+(?:-[a-z0-9]+)*$/')
                            ->notIn(Page::RESERVED_SLUGS)
                            ->unique(ignoreRecord: true)
                            ->validationMessages([
                                'regex' => 'Use lowercase letters, numbers and dashes only (e.g. "partners").',
                                'not_in' => 'This address is used by the system. Pick another one.',
                                'unique' => 'Another collection already uses this prefix.',
                            ])
                            ->disabled(fn (?ContentCollection $record): bool => $record?->entries()->exists() ?? false)
                            ->afterLabel(Info::make(fn (?ContentCollection $record): string => $record?->entries()->exists()
                                ? 'Cannot be changed while the collection has entries, so links to them keep working.'
                                : 'Entries are at /prefix/entry. A page at the same address (/prefix) can be their overview.')),
                        ToggleButtons::make('order_by')
                            ->label('Order of entries')
                            ->options(CollectionOrder::class)
                            ->default(CollectionOrder::Manual)
                            ->inline()
                            ->required()
                            ->afterLabel(Info::make('By date (e.g. News): every entry has a date, shown on the website.')),
                        Radio::make('layout')
                            ->label('Page layout')
                            ->options(EntryLayout::class)
                            ->default(EntryLayout::Standard)
                            ->required()
                            ->afterLabel(Info::make('How the top of every entry\'s page looks. The blocks of the entry follow below it.')),
                    ])
                    ->columnSpan(['lg' => 2]),
                Section::make('Tags')
                    ->description('To sort entries into groups. Drag to change the order; the order sets their colour on the website.')
                    ->schema([
                        Repeater::make('tags')
                            ->hiddenLabel()
                            ->relationship()
                            ->simple(
                                TextInput::make('name')
                                    ->required()
                                    ->maxLength(100)
                                    ->distinct()
                                    ->placeholder('Local discounts'),
                            )
                            ->orderColumn('sort')
                            ->defaultItems(0)
                            ->addActionLabel('Add a tag'),
                    ])
                    ->columnSpan(['lg' => 1]),
            ])
            ->columns(['lg' => 3]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->description(fn (ContentCollection $record): string => '/'.$record->prefix.'/…'),
                TextColumn::make('entries_count')
                    ->label('Entries')
                    ->counts('entries'),
                TextColumn::make('tags.name')
                    ->label('Tags')
                    ->badge()
                    ->color('gray')
                    ->placeholder('No tags'),
                TextColumn::make('order_by')
                    ->label('Order'),
            ])
            ->defaultSort('name')
            ->paginated(false)
            ->recordUrl(fn (ContentCollection $record): string => self::getUrl('edit', ['record' => $record]))
            ->recordActions([
                Action::make('entries')
                    ->icon(Heroicon::OutlinedRectangleStack)
                    ->url(fn (ContentCollection $record): string => CollectionEntryResource::getUrl('index', ['collection' => $record])),
                EditAction::make(),
                // Only empty collections (ContentCollectionPolicy).
                DeleteAction::make(),
            ])
            ->emptyStateHeading('No collections yet')
            ->emptyStateDescription('A collection is a list of similar things with their own pages, e.g. Partners, Board or News.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCollections::route('/'),
            'create' => CreateCollection::route('/create'),
            'edit' => EditCollection::route('/{record}/edit'),
        ];
    }
}

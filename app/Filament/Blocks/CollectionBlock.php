<?php

namespace App\Filament\Blocks;

use App\Filament\Forms\Info;
use App\Models\CollectionTag;
use App\Models\ContentCollection;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * A list of the entries of a collection (Collections → …), with page numbers or a "Load more" button.
 * Stored as {type: "collection", data: {collection: id, tags: list<id> (empty = all), template, per_page, paging}}.
 */
class CollectionBlock
{
    public const string NAME = 'collection';

    public const string LABEL = 'Collection';

    public const string DESCRIPTION = 'List of partners, news or other entries';

    public const string DETAILS = 'A list of partners, news or another collection, with page numbers or a "Load more" button.';

    public const Heroicon ICON = Heroicon::Squares2x2;

    /** How the entries look; each has a view in resources/views/collections. */
    public const array TEMPLATES = [
        'logos' => 'Logos',
        'cards' => 'Cards',
        'list' => 'List',
        'portraits' => 'Portraits',
    ];

    /** How more items are reached when there are more than per_page. */
    public const array PAGING = [
        'pages' => 'Page numbers',
        'load_more' => '"Load more" button',
        'none' => 'First page only',
    ];

    public static function make(): Block
    {
        return Block::make(self::NAME)
            ->label(fn (?array $state): string => self::LABEL.(filled($summary = self::summary($state)) ? ' · '.$summary : ''))
            ->icon(self::ICON)
            ->schema([
                Select::make('collection')
                    ->label('Show')
                    ->options(fn (): array => ContentCollection::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->default(fn (): ?int => ContentCollection::query()->orderBy('name')->first()?->id)
                    ->required()
                    ->live()
                    // Tags belong to one collection.
                    ->afterStateUpdated(fn (Set $set): mixed => $set('tags', []))
                    ->afterLabel(Info::make('Collections are made under Collections → Manage collections.')),
                Select::make('tags')
                    ->multiple()
                    ->options(fn (Get $get): array => CollectionTag::query()->where('collection_id', $get('collection'))->orderBy('sort')->pluck('name', 'id')->all())
                    ->visible(fn (Get $get): bool => CollectionTag::query()->where('collection_id', $get('collection'))->exists())
                    ->placeholder('All')
                    ->live()
                    ->afterLabel(Info::make('Only entries with one of these tags; empty = all.')),
                ToggleButtons::make('template')
                    ->options(self::TEMPLATES)
                    ->icons([
                        'logos' => Heroicon::OutlinedSquares2x2,
                        'cards' => Heroicon::OutlinedRectangleStack,
                        'list' => Heroicon::OutlinedListBullet,
                        'portraits' => Heroicon::OutlinedUserGroup,
                    ])
                    ->default('cards')
                    ->inline()
                    ->required()
                    ->afterLabel(Info::make('Logos: image and title. Cards: also two lines of text. List: one per row, with tags, date and text. Portraits: square photos cut around their focus point (set in the media library), with title and text. Each entry links to its own page.')),
                Text::make(function (Get $get): string {
                    $count = self::find($get('collection'))?->publishedEntries(self::ids($get('tags')))->count();

                    return $count === null ? '' : "Currently {$count} published ".Str::plural('entry', $count).'.';
                }),
                Grid::make(['md' => 2])
                    ->schema([
                        TextInput::make('per_page')
                            ->label('Items per page')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(100)
                            ->default(12)
                            ->required()
                            // 1, 2, 3, 4 or 6 in a row, by template and screen size.
                            ->afterLabel(Info::make('12, 24, 36 … fill whole rows on every screen size.')),
                        ToggleButtons::make('paging')
                            ->label('More items')
                            ->options(self::PAGING)
                            ->default('pages')
                            ->inline()
                            ->required()
                            ->afterLabel(Info::make('When there are more items than fit on one page.')),
                    ]),
            ]);
    }

    public static function find(mixed $id): ?ContentCollection
    {
        return is_numeric($id) ? ContentCollection::query()->find((int) $id) : null;
    }

    /**
     * @return list<int>
     */
    public static function ids(mixed $ids): array
    {
        return array_values(array_map(intval(...), array_filter((array) $ids, is_numeric(...))));
    }

    /**
     * e.g. "Partners: ESNcard discounts".
     *
     * @param  array<string, mixed>|null  $state
     */
    private static function summary(?array $state): string
    {
        $collection = self::find($state['collection'] ?? null);

        if ($collection === null) {
            return '';
        }

        $tags = self::ids($state['tags'] ?? []);

        return $collection->name.': '.($tags === [] ? 'all' : $collection->tags()->whereKey($tags)->pluck('name')->implode(', '));
    }
}

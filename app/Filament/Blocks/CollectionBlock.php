<?php

namespace App\Filament\Blocks;

use App\Support\Collections\Collections;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * A list of items of a content type (Collections → Partners, later News …), with page numbers or a "Load more" button.
 * Stored as {type: "collection", data: {source: "partners", partners: {…source options}, per_page, paging}}.
 */
class CollectionBlock
{
    public const string NAME = 'collection';

    public const string LABEL = 'Collection';

    public const string DESCRIPTION = 'A list of partners, with page numbers or a "Load more" button.';

    public const Heroicon ICON = Heroicon::Squares2x2;

    /** How more items are reached when there are more than per_page. */
    public const array PAGING = [
        'pages' => 'Page numbers',
        'load_more' => '"Load more" button',
        'none' => 'First page only',
    ];

    public static function make(): Block
    {
        $sources = Collections::options();

        return Block::make(self::NAME)
            ->label(fn (?array $state): string => self::LABEL.(filled($summary = self::summary($state)) ? ' · '.$summary : ''))
            ->icon(self::ICON)
            ->schema([
                Select::make('source')
                    ->label('Show')
                    ->options($sources)
                    ->default(array_key_first($sources))
                    ->required()
                    ->live()
                    ->selectablePlaceholder(false),
                ...collect(Collections::SOURCES)->map(fn (string $source): Group => Group::make($source::optionsSchema())
                    ->statePath($source::key())
                    ->visible(fn (Get $get): bool => $get('source') === $source::key()))->all(),
                Text::make(function (Get $get): string {
                    $source = Collections::find($get('source'));

                    if ($source === null) {
                        return '';
                    }

                    $count = $source::query((array) $get($source::key()))->count();

                    return "Currently {$count} ".Str::plural('item', $count).'.';
                }),
                Grid::make(['md' => 2])
                    ->schema([
                        TextInput::make('per_page')
                            ->label('Items per page')
                            ->integer()
                            ->minValue(1)
                            ->maxValue(100)
                            ->default(12)
                            ->required(),
                        ToggleButtons::make('paging')
                            ->label('More items')
                            ->options(self::PAGING)
                            ->default('pages')
                            ->inline()
                            ->required()
                            ->helperText('When there are more items than fit on one page.'),
                    ]),
            ]);
    }

    /**
     * e.g. "Partners: ESNcard discounts".
     *
     * @param  array<string, mixed>|null  $state
     */
    private static function summary(?array $state): string
    {
        $source = Collections::find(is_string($state['source'] ?? null) ? $state['source'] : null);

        if ($source === null) {
            return '';
        }

        return $source::label().': '.$source::summary((array) ($state[$source::key()] ?? []));
    }
}

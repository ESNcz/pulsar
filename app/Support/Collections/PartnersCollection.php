<?php

namespace App\Support\Collections;

use App\Models\Partner;
use App\Models\PartnerCategory;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;

/**
 * Published partners (Collections → Partners), in their manual order; optionally only some categories.
 * Options: {categories: list<int> (empty = all), layout: "logos"|"summary"|"cards"}.
 */
final class PartnersCollection implements CollectionSource
{
    public static function key(): string
    {
        return 'partners';
    }

    public static function label(): string
    {
        return 'Partners';
    }

    public static function optionsSchema(): array
    {
        return [
            Select::make('categories')
                ->label('Categories')
                ->multiple()
                ->options(fn (): array => PartnerCategory::query()->orderBy('sort')->pluck('name', 'id')->all())
                ->placeholder('All partners')
                ->live()
                ->helperText('Only partners in these categories; empty = all partners.'),
            ToggleButtons::make('layout')
                ->label('Layout')
                ->options([
                    'logos' => 'Logos',
                    'summary' => 'Short cards',
                    'cards' => 'Cards',
                ])
                ->icons([
                    'logos' => Heroicon::OutlinedSquares2x2,
                    'summary' => Heroicon::OutlinedQueueList,
                    'cards' => Heroicon::OutlinedRectangleStack,
                ])
                ->default('cards')
                ->inline()
                ->required()
                ->helperText('Each partner links to its own page. Logos: logo and name. Short cards: logo, name and the start of the description. Cards: category, logo, name and two lines of the description.'),
        ];
    }

    /**
     * @param  array<string, mixed>  $options
     * @return Builder<Partner>
     */
    public static function query(array $options): Builder
    {
        $categories = array_values(array_filter((array) ($options['categories'] ?? []), is_numeric(...)));

        return Partner::query()
            ->published()
            ->with(['logo', 'categories'])
            ->when($categories !== [], fn (Builder $query) => $query->whereHas('categories', fn (Builder $query) => $query->whereKey($categories)))
            ->orderBy('sort');
    }

    /**
     * @param  array<string, mixed>  $options
     */
    public static function summary(array $options): string
    {
        $categories = array_values(array_filter((array) ($options['categories'] ?? []), is_numeric(...)));

        return $categories === []
            ? 'all'
            : PartnerCategory::query()->whereKey($categories)->orderBy('sort')->pluck('name')->implode(', ');
    }
}

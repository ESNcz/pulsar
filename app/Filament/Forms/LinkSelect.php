<?php

namespace App\Filament\Forms;

use App\Support\Pages\PageLinks;
use Filament\Forms\Components\Select;

/**
 * Picks where something links to: a page, a collection entry, or another address typed or pasted into the search.
 * Name the field "link" or "url" inside a block; App\Support\Pages\PageLinks::resolve() turns the stored value into an
 * address for the website.
 */
class LinkSelect
{
    public static function make(string $name = 'link'): Select
    {
        return Select::make($name)
            ->label('Link')
            ->placeholder('Pick a page or paste an address')
            ->searchable()
            ->options(fn (): array => PageLinks::options())
            ->getSearchResultsUsing(fn (string $search): array => PageLinks::options($search))
            ->getOptionLabelUsing(fn (mixed $value): ?string => PageLinks::label($value))
            ->noSearchResultsMessage('Nothing found. For another website, paste its address (https://…).')
            ->validationMessages(['in' => 'This page no longer exists or the address is not valid. Pick another one.']);
    }
}

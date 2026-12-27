<?php

namespace App\Filament\Forms;

use Closure;
use Filament\Forms\Components\Field;
use Filament\Infolists\Components\Entry;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

/**
 * Explains a field behind an "i" right after its label, shown on hover, click and keyboard focus
 * (resources/views/filament/info.blade.php). Only for explanations: what editors must see without asking (limits of
 * uploads, warnings, a preview of the address) stays under the field as helperText().
 */
class Info
{
    /**
     * For afterLabel() of a field: ->afterLabel(Info::make('…')). Replaces hintIcon(); hint actions stay on the right.
     *
     * @param  string|Closure  $text  a closure returns the text and gets what Filament passes to those of the field ($livewire, $record, …)
     */
    public static function make(string|Closure $text): Closure
    {
        return fn (Field|Entry $component): Schema => Schema::between([
            View::make('filament.info')->viewData(['text' => (string) $component->evaluate($text)]),
            ...($component instanceof Field ? $component->getHintActions() : []),
        ]);
    }

    /**
     * For headings of sections and columns, which have no place after them.
     */
    public static function heading(string $heading, string $text): HtmlString
    {
        return new HtmlString(e($heading).' &nbsp;'.view('filament.info', ['text' => $text])->render());
    }
}

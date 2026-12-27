<?php

namespace App\Filament\Blocks;

use App\Filament\Forms\Info;
use App\Filament\Forms\LinkSelect;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Repeater\TableColumn;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * One or more links shown as buttons, each with its own look.
 * Stored as {type: "buttons", data: {buttons: [{label, url, type}]}}.
 */
class ButtonsBlock
{
    public const string NAME = 'buttons';

    public const string LABEL = 'Buttons';

    public const string DESCRIPTION = 'Links as buttons';

    public const string DETAILS = 'Links as buttons, e.g. a website or a sign-up form.';

    public const Heroicon ICON = Heroicon::CursorArrowRays;

    /** The looks of x-site.button (its "variant"). */
    public const array TYPES = [
        'solid' => 'Solid',
        'outline' => 'Outline',
        'text' => 'Text link',
    ];

    public static function make(): Block
    {
        return Block::make(self::NAME)
            ->label(fn (?array $state): string => self::LABEL.(filled($labels = self::labels($state)) ? ' · '.$labels : ''))
            ->icon(self::ICON)
            ->schema([
                Repeater::make('buttons')
                    ->hiddenLabel()
                    ->table([
                        TableColumn::make('Label')->markAsRequired(),
                        TableColumn::make('Link')->markAsRequired(),
                        TableColumn::make(Info::heading('Type', 'Solid stands out the most: use it for the main action, Outline or Text link for the others.'))->markAsRequired()->width('10rem'),
                    ])
                    ->schema([
                        TextInput::make('label')
                            ->required()
                            ->maxLength(100)
                            ->placeholder('Website'),
                        LinkSelect::make('url')
                            ->required(),
                        Select::make('type')
                            ->options(self::TYPES)
                            ->default('solid')
                            ->selectablePlaceholder(false)
                            ->required(),
                    ])
                    ->minItems(1)
                    ->defaultItems(1)
                    ->addActionLabel('Add a button'),
            ]);
    }

    /**
     * @param  array<string, mixed>|null  $state
     */
    private static function labels(?array $state): string
    {
        return collect((array) ($state['buttons'] ?? []))->pluck('label')->filter()->implode(', ');
    }
}

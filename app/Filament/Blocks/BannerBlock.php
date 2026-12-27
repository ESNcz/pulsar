<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * A dark blue banner over the whole width: title, text and buttons, with a photo on the right cut around its focus
 * point (on phones under the text). Made for the top of the homepage, but works anywhere on a page.
 * Stored as {type: "banner", data: {title, text, buttons: [{label, url, type}], image_id}}. The photo's
 * alternative text comes from the media library.
 */
class BannerBlock
{
    public const string NAME = 'banner';

    public const string LABEL = 'Banner';

    public const string DESCRIPTION = 'A wide banner with a title, text, buttons and a photo, e.g. at the top of the homepage.';

    public const Heroicon ICON = Heroicon::Megaphone;

    public static function make(): Block
    {
        return Block::make(self::NAME)
            ->label(fn (?array $state): string => self::LABEL.(filled($title = $state['title'] ?? null) ? ' · '.$title : ''))
            ->icon(self::ICON)
            ->schema([
                TextInput::make('title')
                    ->required()
                    ->maxLength(100)
                    ->helperText('As the first block of the homepage, or of a page that hides its title, this is the page\'s main heading.'),
                Textarea::make('text')
                    ->rows(3)
                    ->autosize()
                    ->maxLength(500)
                    ->helperText('Optional: two or three short sentences work best.'),
                ButtonsBlock::repeater()
                    ->label('Buttons')
                    ->hiddenLabel(false)
                    ->minItems(0)
                    ->maxItems(3)
                    ->defaultItems(0),
                ImageBlock::imagePicker(required: false)
                    ->helperText('Optional. The banner shows only a part of the photo; set what stays visible with its "Focus point" in the media library, where its alternative text is too. The left edge fades into the blue.'),
            ]);
    }
}

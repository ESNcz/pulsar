<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * A dark blue banner over the whole width: title and text, with a photo on the right cut around its focus point (on
 * phones under the text); as a whole it links to a page or website. With several slides it changes every few seconds.
 * Stored as {type: "banner", data: {slides: [{title, text, link, image_id}], seconds}}.
 */
class BannerBlock
{
    public const string NAME = 'banner';

    public const string LABEL = 'Banner';

    public const string DESCRIPTION = 'A wide banner with a photo, title, text and link, e.g. at the top of the homepage. Several slides change every few seconds.';

    public const Heroicon ICON = Heroicon::Megaphone;

    public const int DEFAULT_SECONDS = 7;

    public const int MIN_SECONDS = 3;

    public const int MAX_SECONDS = 30;

    public static function make(): Block
    {
        return Block::make(self::NAME)
            ->label(fn (?array $state): string => self::LABEL.(filled($titles = self::titles($state)) ? ' · '.$titles : ''))
            ->icon(self::ICON)
            ->schema([
                Repeater::make('slides')
                    ->schema([
                        TextInput::make('title')
                            ->required()
                            ->maxLength(100)
                            ->live(onBlur: true),
                        Textarea::make('text')
                            ->rows(2)
                            ->autosize()
                            ->maxLength(300)
                            ->helperText('Optional: one or two short sentences.'),
                        TextInput::make('link')
                            ->maxLength(2048)
                            ->regex(ImageBlock::LINK_PATTERN)
                            ->validationMessages(['regex' => 'Start with https://, mailto:, tel: or / (a page of this site).'])
                            ->placeholder('https://… or /page')
                            ->helperText('Optional: opens when the banner is clicked: a web address or a page of this site.'),
                        ImageBlock::imagePicker(required: false, help: 'Optional. The banner shows only a part of the photo; set what stays visible with its "Focus point" in the media library. The left edge fades into the blue.'),
                    ])
                    ->itemLabel(fn (array $state): ?string => $state['title'] ?? null)
                    ->collapsible()
                    ->minItems(1)
                    ->maxItems(8)
                    ->defaultItems(1)
                    ->addActionLabel('Add a slide')
                    // "Seconds per slide" appears with the second slide.
                    ->partiallyRenderAfterActionsCalled(false)
                    ->helperText('One slide is a still banner; two or more change by themselves (up to five work best). As the first block of the homepage, or of a page that hides its title, the first title is the page\'s main heading.'),
                TextInput::make('seconds')
                    ->label('Seconds per slide')
                    ->integer()
                    ->minValue(self::MIN_SECONDS)
                    ->maxValue(self::MAX_SECONDS)
                    ->default(self::DEFAULT_SECONDS)
                    ->required()
                    ->visible(fn (Get $get): bool => count((array) $get('slides')) > 1)
                    ->dehydratedWhenHidden()
                    ->helperText('Visitors can pause it. It also waits while the mouse is over it.'),
            ]);
    }

    /**
     * @param  array<string, mixed>|null  $state
     */
    private static function titles(?array $state): string
    {
        return collect((array) ($state['slides'] ?? []))->pluck('title')->filter()->implode(', ');
    }
}

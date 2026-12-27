<?php

namespace App\Filament\Blocks;

use App\Filament\Forms\Info;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\ToggleButtons;
use Filament\Support\Icons\Heroicon;

/**
 * Text next to an image: the image on the left or the right (on phones above the text). Both are optional; with only
 * one of them the website shows it alone.
 * Stored as {type: "text_image", data: {body: "<p>…</p>", image_id, image_position: "left"|"right"}}.
 */
class TextImageBlock
{
    public const string NAME = 'text_image';

    public const string LABEL = 'Text and image';

    public const string DESCRIPTION = 'Text next to an image';

    public const string DETAILS = 'Text next to an image, the image on the left or the right.';

    public const Heroicon ICON = Heroicon::ViewColumns;

    public static function make(): Block
    {
        return Block::make(self::NAME)
            ->label(fn (?array $state): string => self::LABEL.(filled($preview = RichTextBlock::preview($state)) ? ' · '.$preview : ''))
            ->icon(self::ICON)
            ->schema([
                ImageBlock::imagePicker(required: false),
                ToggleButtons::make('image_position')
                    ->label('Image side')
                    ->options([
                        'left' => 'On the left',
                        'right' => 'On the right',
                    ])
                    ->icons([
                        'left' => Heroicon::ArrowLeft,
                        'right' => Heroicon::ArrowRight,
                    ])
                    ->default('right')
                    ->inline()
                    ->required()
                    ->afterLabel(Info::make('Next to the text on the website; on phones above it.')),
                RichTextBlock::editor('body', withTablesAndImages: false)
                    ->label('Text'),
            ]);
    }
}

<?php

namespace App\Filament\Blocks;

use App\Models\Media;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;

/**
 * One image from the media library, optionally with a caption and a link.
 * Stored as {type: "image", data: {image_id, alt, caption, link, width: "content"|"full"}}.
 */
class ImageBlock
{
    public const string NAME = 'image';

    public const string LABEL = 'Image';

    public const string DESCRIPTION = 'One image from the media library, with an optional caption and link.';

    public const Heroicon ICON = Heroicon::Photo;

    /** Links: a web address, an email or phone link, or a path on this site. */
    public const string LINK_PATTERN = '#^(https?://|mailto:|tel:|/)#i';

    public static function make(): Block
    {
        return Block::make(self::NAME)
            ->label(fn (?array $state): string => self::LABEL.(filled($name = self::mediaName($state['image_id'] ?? null)) ? ' · '.$name : ''))
            ->icon(self::ICON)
            ->schema([
                self::imagePicker(),
                self::altInput(),
                Grid::make(['md' => 2])
                    ->schema([
                        TextInput::make('caption')
                            ->maxLength(255)
                            ->helperText('Shown under the image.'),
                        TextInput::make('link')
                            ->label('Link')
                            ->placeholder('https://… or /page')
                            ->maxLength(2048)
                            ->regex(self::LINK_PATTERN)
                            ->validationMessages(['regex' => 'Start with https://, mailto:, tel: or / (a page of this site).'])
                            ->helperText('Optional: opens when the image is clicked.'),
                    ]),
                ToggleButtons::make('width')
                    ->options([
                        'content' => 'Text width',
                        'full' => 'Full width',
                    ])
                    ->default('content')
                    ->inline()
                    ->required(),
            ]);
    }

    public static function imagePicker(bool $required = true): CuratorPicker
    {
        return CuratorPicker::make('image_id')
            ->label('Image')
            ->acceptedFileTypes(['image/*'])
            ->required($required)
            ->live()
            ->helperText('Picked from or uploaded to the media library.');
    }

    public static function altInput(): TextInput
    {
        return TextInput::make('alt')
            ->label('Alternative text')
            ->maxLength(255)
            ->placeholder(fn (Get $get): string => self::media($get('image_id'))->alt ?? 'Describe the image')
            ->helperText('For people who cannot see the image. Empty: the alternative text from the media library.');
    }

    public static function media(mixed $id): ?Media
    {
        $id = is_array($id) ? array_values($id)[0] ?? null : $id;

        return is_numeric($id) ? Media::query()->find($id) : null;
    }

    private static function mediaName(mixed $id): ?string
    {
        $media = self::media($id);

        return $media === null ? null : (string) ($media->title ?: $media->name);
    }
}

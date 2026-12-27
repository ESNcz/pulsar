<?php

namespace App\Filament\Blocks;

use App\Models\Media;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Awcodes\Curator\Resources\Media\MediaResource;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Schemas\Components\Grid;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * One image from the media library, optionally with a caption and a link.
 * Stored as {type: "image", data: {image_id, caption, link, width: "content"|"full"}}. The alternative text is the
 * image's own, from the media library.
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

    /**
     * With a reminder when the chosen image has no alternative text: blocks have no field for it, it belongs to the image.
     */
    public static function imagePicker(bool $required = true, string $help = 'Picked from or uploaded to the media library.'): CuratorPicker
    {
        return CuratorPicker::make('image_id')
            ->label('Image')
            ->acceptedFileTypes(['image/*'])
            ->required($required)
            ->live()
            ->helperText(function (mixed $state) use ($help): string|HtmlString {
                $media = self::media($state);

                if ($media === null || filled($media->alt)) {
                    return $help;
                }

                return new HtmlString(e($help).' <strong>This image has no alternative text for people who cannot see it.</strong> '
                    .'<a href="'.e(MediaResource::getUrl('edit', ['record' => $media])).'" target="_blank" class="font-medium underline">Add it in the media library</a>');
            });
    }

    /**
     * @param  mixed  $id  as stored (an id), or the picker's state in an open form (a list with the image's attributes)
     */
    public static function media(mixed $id): ?Media
    {
        $id = is_array($id) ? array_values($id)[0] ?? null : $id;
        $id = is_array($id) ? $id['id'] ?? null : $id;

        return is_numeric($id) ? Media::query()->find($id) : null;
    }

    private static function mediaName(mixed $id): ?string
    {
        $media = self::media($id);

        return $media === null ? null : (string) ($media->title ?: $media->name);
    }
}

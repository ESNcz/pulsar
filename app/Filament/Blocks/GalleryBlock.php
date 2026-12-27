<?php

namespace App\Filament\Blocks;

use App\Filament\Forms\Info;
use App\Models\Media;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Several images in a row that slides sideways; a click shows an image large with its alternative text.
 * Stored as {type: "gallery", data: {title, image_ids: [1, 2, …]}}, the images in the editor's order.
 */
class GalleryBlock
{
    public const string NAME = 'gallery';

    public const string LABEL = 'Gallery';

    public const string DESCRIPTION = 'Row of photos to slide through';

    public const string DETAILS = 'Photos in a row that visitors slide with arrows, the mouse or a finger. A click shows a photo large, with its alternative text.';

    public const Heroicon ICON = Heroicon::RectangleStack;

    public const int MAX_IMAGES = 50;

    public static function make(): Block
    {
        return Block::make(self::NAME)
            ->label(fn (?array $state): string => self::LABEL.(filled($state['title'] ?? null) ? ' · '.$state['title'] : ''))
            ->icon(self::ICON)
            ->schema([
                TextInput::make('title')
                    ->maxLength(100)
                    ->live(onBlur: true)
                    ->afterLabel(Info::make('Optional: a heading above the photos.')),
                CuratorPicker::make('image_ids')
                    ->label('Images')
                    ->multiple()
                    ->maxItems(self::MAX_IMAGES)
                    ->acceptedFileTypes(['image/*'])
                    ->required()
                    ->live()
                    ->afterLabel(Info::make('Picked from or uploaded to the media library; select several at once. Drag them to change the order. The alternative text of each photo is shown under it when it is opened.'))
                    ->helperText(fn (mixed $state): ?string => self::missingTexts($state)),
            ]);
    }

    /**
     * @param  mixed  $state  the picker's state in an open form: a list with the images' attributes
     */
    private static function missingTexts(mixed $state): ?string
    {
        $ids = collect(is_array($state) ? $state : [])->map(fn (mixed $image): mixed => is_array($image) ? $image['id'] ?? null : $image)->filter();
        $missing = $ids->isEmpty() ? 0 : Media::query()->whereKey($ids)->where(fn ($query) => $query->whereNull('alt')->orWhere('alt', ''))->count();

        return $missing === 0 ? null : $missing.' '.Str::plural('image', $missing).' without alternative text: visitors see no description when they open '
            .($missing === 1 ? 'it' : 'them').'. Add it in the media library.';
    }
}

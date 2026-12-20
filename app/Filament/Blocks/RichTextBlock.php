<?php

namespace App\Filament\Blocks;

use App\Filament\RichEditor\ListIndentPlugin;
use Awcodes\Curator\Components\Forms\RichEditor\AttachCuratorMediaPlugin;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\RichEditor;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Str;

/**
 * Formatted text: headings (H2–H5), alignment, nested lists, links, tables, quotes and images from the media library.
 * Stored as {type: "rich_text", data: {body: "<p>…</p>"}}.
 */
class RichTextBlock
{
    public const string NAME = 'rich_text';

    public const string LABEL = 'Rich text';

    public const string DESCRIPTION = 'Text with headings, lists, links, tables, quotes and images.';

    public const Heroicon ICON = Heroicon::Bars3BottomLeft;

    public static function make(): Block
    {
        return Block::make(self::NAME)
            // In the picker: "Rich text"; on an added block: "Rich text · first words of the text".
            ->label(fn (?array $state): string => self::LABEL.(filled($preview = self::preview($state)) ? ' · '.$preview : ''))
            ->icon(self::ICON)
            ->schema([
                RichEditor::make('body')
                    ->hiddenLabel()
                    // Images come from the media library (WebP, sized), not a separate upload.
                    ->plugins([AttachCuratorMediaPlugin::make(), ListIndentPlugin::make()])
                    ->toolbarButtons([
                        ['bold', 'italic', 'underline', 'strike', 'link'],
                        ['h2', 'h3', 'h4', 'h5'],
                        ['alignStart', 'alignCenter', 'alignEnd'],
                        ['bulletList', 'orderedList', 'outdent', 'indent'],
                        ['blockquote', 'table'],
                        ['attachCuratorMedia'],
                        ['undo', 'redo'],
                    ]),
            ]);
    }

    /**
     * @param  array<string, mixed>|null  $state
     */
    private static function preview(?array $state): string
    {
        $body = $state['body'] ?? null;

        if (! is_string($body)) {
            return '';
        }

        return Str::limit(trim((string) preg_replace('/\s+/u', ' ', strip_tags(str_replace('<', ' <', $body)))), 60);
    }
}

<?php

namespace App\Filament\Blocks;

use App\Filament\RichEditor\ListIndentPlugin;
use Awcodes\Curator\Components\Forms\RichEditor\AttachCuratorMediaPlugin;
use Filament\Forms\Components\Builder\Block;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\RichContentRenderer;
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

    public const string DESCRIPTION = 'Headings, lists, tables and images';

    public const string DETAILS = 'Text with headings, lists, links, tables, quotes and images.';

    public const Heroicon ICON = Heroicon::Bars3BottomLeft;

    public static function make(): Block
    {
        return Block::make(self::NAME)
            // In the picker: "Rich text"; on an added block: "Rich text · first words of the text".
            ->label(fn (?array $state): string => self::LABEL.(filled($preview = self::preview($state)) ? ' · '.$preview : ''))
            ->icon(self::ICON)
            ->schema([
                self::editor('body')
                    ->hiddenLabel(),
            ]);
    }

    /**
     * The rich text editor of the text blocks; $withTablesAndImages false leaves out tables and inline images
     * (for blocks that have their own image).
     */
    public static function editor(string $name, bool $withTablesAndImages = true): RichEditor
    {
        return RichEditor::make($name)
            // Images come from the media library (WebP, sized), not a separate upload.
            ->plugins([AttachCuratorMediaPlugin::make(), ListIndentPlugin::make()])
            ->toolbarButtons(array_values(array_filter([
                ['bold', 'italic', 'underline', 'strike', 'link'],
                ['h2', 'h3', 'h4', 'h5'],
                ['alignStart', 'alignCenter', 'alignEnd'],
                ['bulletList', 'orderedList', 'outdent', 'indent'],
                $withTablesAndImages ? ['blockquote', 'table'] : ['blockquote'],
                $withTablesAndImages ? ['attachCuratorMedia'] : null,
                ['undo', 'redo'],
            ])));
    }

    /**
     * @param  array<string, mixed>|null  $state
     */
    public static function preview(?array $state, string $key = 'body'): string
    {
        $body = $state[$key] ?? null;

        // Stored as HTML; while the form is open the editor holds TipTap's JSON document.
        $text = match (true) {
            is_string($body) => strip_tags(str_replace('<', ' <', $body)),
            is_array($body) => rescue(fn (): string => RichContentRenderer::make($body)->toText(), '', report: false),
            default => '',
        };

        return Str::limit(trim((string) preg_replace('/\s+/u', ' ', html_entity_decode($text, ENT_QUOTES | ENT_HTML5))), 60);
    }
}

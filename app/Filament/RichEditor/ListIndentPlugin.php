<?php

namespace App\Filament\RichEditor;

use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Support\Icons\Heroicon;

/**
 * "Indent" and "Outdent" toolbar buttons for lists: move the current list item into or out of a nested list
 * (TipTap's sinkListItem / liftListItem, also Tab / Shift+Tab). Nested lists are plain HTML, so nothing new is stored.
 */
class ListIndentPlugin implements RichContentPlugin
{
    public static function make(): static
    {
        return app(static::class);
    }

    public function getTipTapPhpExtensions(): array
    {
        return [];
    }

    public function getTipTapJsExtensions(): array
    {
        return [];
    }

    public function getEditorTools(): array
    {
        return [
            RichEditorTool::make('indent')
                ->label('Indent list item')
                ->jsHandler('$getEditor()?.chain().focus().sinkListItem(\'listItem\').run()')
                ->activeJsExpression('$getEditor()?.can().sinkListItem(\'listItem\')')
                ->disabledWhenNotActive()
                ->activeStyling(false)
                ->icon(Heroicon::OutlinedChevronDoubleRight),
            RichEditorTool::make('outdent')
                ->label('Outdent list item')
                ->jsHandler('$getEditor()?.chain().focus().liftListItem(\'listItem\').run()')
                ->activeJsExpression('$getEditor()?.can().liftListItem(\'listItem\')')
                ->disabledWhenNotActive()
                ->activeStyling(false)
                ->icon(Heroicon::OutlinedChevronDoubleLeft),
        ];
    }

    public function getEditorActions(): array
    {
        return [];
    }
}

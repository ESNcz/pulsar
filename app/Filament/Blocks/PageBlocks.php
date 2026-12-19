<?php

namespace App\Filament\Blocks;

use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Support\Icons\Heroicon;

/**
 * The page's block zone (like a Strapi 5 dynamic zone): editors add blocks
 * from a picker and arrange them top to bottom.
 *
 * To add a block type: create a class with a static make(): Block next to
 * RichTextBlock and list it in blocks(). Its name is stored as the block
 * "type" in pages.content.
 */
class PageBlocks
{
    /**
     * @return list<Block>
     */
    public static function blocks(): array
    {
        return [
            RichTextBlock::make(),
        ];
    }

    public static function field(string $name = 'content'): Builder
    {
        return Builder::make($name)
            ->label('Blocks')
            ->blocks(self::blocks())
            ->addActionLabel('Add a block')
            ->addBetweenActionLabel('Insert a block here')
            ->blockPickerColumns(['default' => 1, 'sm' => 2])
            ->blockPickerWidth('lg')
            ->blockIcons()
            ->blockNumbers(false)
            ->collapsible()
            ->cloneable()
            ->truncateBlockLabel()
            ->hintIcon(Heroicon::InformationCircle, tooltip: 'The page is built from blocks, shown top to bottom. Add one with "Add a block"; drag a block by its handle to reorder it, or use its menu to duplicate or delete it.');
    }
}

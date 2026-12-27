<?php

namespace App\Filament\Blocks;

use App\Filament\Forms\Info;
use Filament\Actions\Action;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Filament\Schemas\Components\View;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

/**
 * The page's block zone (like a Strapi 5 dynamic zone): "Add a block" opens a
 * modal with the block types in collapsible categories, as cards (icon, name,
 * description); blocks are arranged top to bottom.
 *
 * To add a block type: create a class with a static make(): Block and the
 * NAME, LABEL, ICON, DESCRIPTION (a few words, on the picker's card) and DETAILS
 * (a sentence or two, when the card is hovered) constants – the picker reads only
 * those, so it stays fast – next to RichTextBlock and list it under its category in
 * blocks(). Its name is stored as the block "type" in the content column (pages, collection entries).
 */
class PageBlocks
{
    /**
     * @return array<string, list<class-string>> category => block classes
     */
    public static function blocks(): array
    {
        return [
            'Basics' => [
                RichTextBlock::class,
                ImageBlock::class,
                ButtonsBlock::class,
            ],
            'Advanced' => [
                TextImageBlock::class,
                BannerBlock::class,
                GalleryBlock::class,
                HtmlBlock::class,
            ],
            'Collections' => [
                CollectionBlock::class,
            ],
        ];
    }

    public static function field(string $name = 'content'): Builder
    {
        return Builder::make($name)
            ->label('Blocks')
            ->blocks(array_map(
                fn (array $classes): array => array_map(fn (string $class): Block => $class::make(), $classes),
                self::blocks(),
            ))
            // Filament's own drop-down picker is replaced by the "Add a block" modal (opens in the browser).
            ->addable(false)
            ->registerActions([self::addBlockAction()])
            ->belowContent(fn (Builder $component): View => View::make('filament.blocks.picker')->viewData([
                'categories' => self::blocks(),
                'builderKey' => $component->getKey(),
            ]))
            ->blockIcons()
            ->blockNumbers(false)
            ->collapsible()
            // Opened pages show their blocks collapsed (labelled with type and preview); a block opens when clicked.
            ->collapsed()
            ->cloneable()
            ->truncateBlockLabel()
            ->afterLabel(Info::make('The page is built from blocks, shown top to bottom. Add one with "Add a block"; drag a block by its handle to reorder it, or use its menu to duplicate or delete it.'));
    }

    /**
     * Appends the picked block (the same steps as Filament's own add action).
     * Called by the picker modal with {block: name}.
     */
    private static function addBlockAction(): Action
    {
        return Action::make('addBlock')
            ->action(function (array $arguments, Builder $component): void {
                $type = $arguments['block'] ?? null;

                if (! is_string($type) || ! $component->hasBlock($type)) {
                    return;
                }

                $uuid = $component->generateUuid() ?? (string) Str::uuid();
                $items = $component->getRawState();
                $items[$uuid] = ['type' => $type, 'data' => []];

                $component->rawState($items);
                $component->getChildSchema($uuid)?->fill();
                // Only the new block opens, to be filled in; the others stay as they were.
                $component->collapsed(fn (?Schema $item): bool => ! str_contains((string) $item?->getStatePath(), ".{$uuid}."));
                $component->callAfterStateUpdated();

                // Re-render only this field, not the whole form.
                $component->partiallyRender();
            });
    }
}

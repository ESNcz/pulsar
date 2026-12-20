<?php

namespace App\Support\Navigation;

use App\Models\MenuLink;
use App\Models\Page;

/**
 * The "Navigation" section of the page form: a shortcut to the page's own menu link (like Drupal's menu settings on
 * a node). Its fields are not page columns – they are read from and saved to the link.
 */
class PageNavigation
{
    /**
     * @return array{show: bool, parent_id: int|null, label: string|null, sort_order: int}
     */
    public static function state(?Page $page): array
    {
        $link = $page?->menuLink;

        return [
            'show' => $link !== null,
            'parent_id' => $link?->parent_id,
            'label' => $link?->label,
            'sort_order' => $link->sort_order ?? 0,
        ];
    }

    /**
     * @param  array<string, mixed>  $state
     */
    public static function save(Page $page, array $state): void
    {
        $link = $page->menuLink()->first();

        if (! ($state['show'] ?? false)) {
            $link?->delete();

            return;
        }

        ($link ?? new MenuLink(['page_id' => $page->id]))->fill([
            'parent_id' => filled($state['parent_id'] ?? null) ? (int) $state['parent_id'] : null,
            'label' => filled($state['label'] ?? null) ? $state['label'] : null,
            'sort_order' => (int) ($state['sort_order'] ?? 0),
        ])->save();
    }
}

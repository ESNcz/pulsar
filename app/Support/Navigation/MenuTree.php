<?php

namespace App\Support\Navigation;

use App\Models\MenuLink;

/**
 * Builds the site navigation from its menu links.
 *
 * Items sort by order, then label. For visitors ($withHidden = false) a link to a draft page is left out and the
 * links under it move up to its place, so publishing the page later needs no rearranging.
 */
class MenuTree
{
    /**
     * @return list<MenuItem>
     */
    public static function build(bool $withHidden = false): array
    {
        $links = MenuLink::query()->with('page:id,title,slug,status')->get();
        $homepageId = Homepage::current()->id();

        // A parent that does not exist (should not happen) puts the link at the top.
        $ids = $links->pluck('id')->flip();
        $byParent = [];

        foreach ($links as $link) {
            $byParent[$ids->has($link->parent_id) ? $link->parent_id : 0][] = $link;
        }

        return self::children(0, $byParent, $homepageId, $withHidden, []);
    }

    /**
     * Links as select options (id → label indented by depth), for choosing a parent. $without and the links under
     * it are left out, so a link can never end up under itself.
     *
     * @return array<int, string>
     */
    public static function parentOptions(?int $without = null): array
    {
        $options = [];

        $walk = function (array $items, int $depth) use (&$walk, &$options, $without): void {
            foreach ($items as $item) {
                if ($item->link->id === $without) {
                    continue;
                }

                $options[$item->link->id] = str_repeat('— ', $depth).$item->label.($item->isVisible() ? '' : ' (draft)');
                $walk($item->children, $depth + 1);
            }
        };
        $walk(self::build(withHidden: true), 0);

        return $options;
    }

    /**
     * @param  array<int, list<MenuLink>>  $byParent  by parent link id, 0 = top level
     * @param  array<int, true>  $visited  guards against a loop in bad data
     * @return list<MenuItem>
     */
    private static function children(int $parentId, array $byParent, ?int $homepageId, bool $withHidden, array $visited): array
    {
        $items = [];

        foreach ($byParent[$parentId] ?? [] as $link) {
            if (isset($visited[$link->id])) {
                continue;
            }

            $item = new MenuItem(
                link: $link,
                label: $link->title,
                url: match (true) {
                    $link->page === null => (string) $link->url,
                    $link->page->id === $homepageId => '/',
                    default => '/'.$link->page->slug,
                },
                newTab: $link->new_tab,
                order: $link->sort_order,
                children: self::children($link->id, $byParent, $homepageId, $withHidden, $visited + [$link->id => true]),
            );

            if ($withHidden || $item->isVisible()) {
                $items[] = $item;
            } else {
                array_push($items, ...$item->children);
            }
        }

        usort($items, fn (MenuItem $a, MenuItem $b): int => [$a->order, mb_strtolower($a->label)] <=> [$b->order, mb_strtolower($b->label)]);

        return $items;
    }
}

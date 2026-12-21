<?php

namespace App\Support\Navigation;

use App\Enums\PageStatus;
use App\Models\MenuLink;

/**
 * One item of the built navigation, with its children in order.
 */
final readonly class MenuItem
{
    /**
     * @param  list<MenuItem>  $children
     */
    public function __construct(
        public MenuLink $link,
        public string $label,
        public string $url,
        public bool $newTab,
        public int $order,
        public array $children = [],
    ) {}

    /**
     * Links to draft pages are hidden from visitors.
     */
    public function isVisible(): bool
    {
        return $this->link->page === null || $this->link->page->status === PageStatus::Published;
    }

    /**
     * The link points at $url, or one of the links under it does (highlights the parent in the navigation).
     */
    public function isActive(string $url): bool
    {
        if (rtrim($this->url, '/') === rtrim($url, '/')) {
            return true;
        }

        return collect($this->children)->contains(fn (MenuItem $child): bool => $child->isActive($url));
    }
}

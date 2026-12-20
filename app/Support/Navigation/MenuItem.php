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
}

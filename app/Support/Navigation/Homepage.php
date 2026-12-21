<?php

namespace App\Support\Navigation;

use App\Models\Page;
use App\Support\SiteSettings;

/**
 * The page shown at "/" (Settings → Navigation, or "Set as homepage" in the pages list). It must stay published and
 * cannot be deleted while it is the homepage.
 */
class Homepage
{
    public const string SETTING = 'site.homepage_id';

    public function __construct(private readonly SiteSettings $settings) {}

    public static function current(): self
    {
        return app(self::class);
    }

    public function id(): ?int
    {
        $id = $this->settings->get(self::SETTING);

        return is_numeric($id) ? (int) $id : null;
    }

    public function page(): ?Page
    {
        return ($id = $this->id()) === null ? null : Page::query()->find($id);
    }

    public function is(Page $page): bool
    {
        return $page->exists && $this->id() === $page->id;
    }

    public function set(?Page $page): void
    {
        $this->settings->putGroup('site', ['homepage_id' => $page?->id]);
    }
}

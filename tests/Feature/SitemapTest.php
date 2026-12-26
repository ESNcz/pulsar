<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\ContentCollection;
use App\Models\Page;
use App\Support\Navigation\Homepage;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SitemapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['pulsar.installed' => true, 'app.url' => 'https://esn.test']);
    }

    public function test_it_lists_published_pages_and_entries_that_may_be_indexed(): void
    {
        $this->travelTo('2026-12-26 10:00:00');
        $home = Page::query()->create(['title' => 'Home', 'slug' => 'home', 'status' => PageStatus::Published]);
        Homepage::current()->set($home);
        Page::query()->create(['title' => 'About', 'slug' => 'about', 'status' => PageStatus::Published]);
        Page::query()->create(['title' => 'Draft', 'slug' => 'draft']);
        Page::query()->create(['title' => 'Hidden', 'slug' => 'hidden', 'status' => PageStatus::Published, 'seo' => ['noindex' => true]]);
        $partners = ContentCollection::query()->create(['name' => 'Partners', 'prefix' => 'partners']);
        $partners->entries()->create(['title' => 'Acme', 'slug' => 'acme', 'status' => PageStatus::Published]);
        $partners->entries()->create(['title' => 'Later', 'slug' => 'later']);
        $partners->entries()->create(['title' => 'Secret', 'slug' => 'secret', 'status' => PageStatus::Published, 'seo' => ['noindex' => true]]);

        $this->assertSame([
            'https://esn.test/about' => '2026-12-26T10:00:00+00:00',
            'https://esn.test/' => '2026-12-26T10:00:00+00:00',
            'https://esn.test/partners/acme' => '2026-12-26T10:00:00+00:00',
        ], $this->sitemap());
    }

    public function test_it_is_empty_when_the_whole_site_is_noindex(): void
    {
        Page::query()->create(['title' => 'About', 'slug' => 'about', 'status' => PageStatus::Published]);
        app(SiteSettings::class)->putGroup('seo', ['noindex' => true]);

        $this->assertSame([], $this->sitemap());
    }

    public function test_robots_txt_names_the_sitemap(): void
    {
        $response = $this->get('/robots.txt')->assertOk()->assertHeader('Content-Type', 'text/plain; charset=UTF-8');

        $this->assertSame("User-agent: *\nDisallow:\n\nSitemap: https://esn.test/sitemap.xml\n", $response->getContent());
    }

    /**
     * @return array<string, string> address => last change
     */
    private function sitemap(): array
    {
        $response = $this->get('/sitemap.xml')->assertOk()->assertHeader('Content-Type', 'application/xml; charset=UTF-8');
        $xml = simplexml_load_string((string) $response->getContent());
        $this->assertNotFalse($xml);
        $urls = [];

        foreach ($xml->url as $url) {
            $urls[(string) $url->loc] = (string) $url->lastmod;
        }

        return $urls;
    }
}

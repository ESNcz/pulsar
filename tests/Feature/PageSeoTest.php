<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\Page;
use App\Support\Seo\PageSeo;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PageSeoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['app.url' => 'https://esn.test', 'pulsar.organisation_code' => 'CZ']);
        // The organisation's stored data and logo.
        Storage::disk('public')->put('organisation/logo-0123456789.png', 'png');
        app(SiteSettings::class)->putGroup('organisation', ['name' => 'ESN Czech Republic', 'logo' => 'organisation/logo-0123456789.png', 'twitter' => 'https://twitter.com/esn_cz?s=20']);
        app(SiteSettings::class)->putGroup('seo', [
            'description' => 'Site description',
            'keywords' => 'erasmus, czech',
        ]);
    }

    public function test_values_are_derived_from_the_page_then_the_site(): void
    {
        Storage::disk('public')->put('media/party.webp', 'image');
        $long = str_repeat('Lorem ipsum dolor sit amet. ', 10);
        $page = $this->page("<h2>Welcome</h2><p>{$long}</p><img src=\"/storage/media/party.webp\" alt=\"\">");

        $seo = app(PageSeo::class)->for($page);

        $this->assertSame('About | ESN Czech Republic', $seo['title']);
        $this->assertStringStartsWith('Welcome Lorem ipsum', (string) $seo['description']);
        $this->assertLessThanOrEqual(PageSeo::DESCRIPTION_LENGTH + 1, mb_strlen((string) $seo['description']));
        $this->assertStringEndsWith('…', (string) $seo['description']);
        $this->assertSame('erasmus, czech', $seo['keywords']);
        $this->assertSame('index, follow', $seo['robots']);
        $this->assertSame('https://esn.test/about', $seo['canonical']);
        $this->assertSame('https://esn.test/storage/media/party.webp', $seo['image']);
        $this->assertSame('ESN Czech Republic', $seo['site_name']);
        $this->assertSame('summary_large_image', $seo['twitter_card']);
        $this->assertSame('@esn_cz', $seo['twitter_site']);
        $this->assertSame(PageSeo::THEME_COLOR, $seo['theme_color']);
    }

    public function test_page_fields_win_and_empty_content_falls_back_to_the_site(): void
    {
        $page = $this->page('', [
            'title' => 'Custom title',
            'description' => 'Custom description',
            'noindex' => true,
        ]);

        $seo = app(PageSeo::class)->for($page);

        $this->assertSame('Custom title', $seo['title']);
        $this->assertSame('Custom description', $seo['description']);
        $this->assertSame('noindex, follow', $seo['robots']);
        $this->assertSame('https://esn.test/about', $seo['canonical']);
        $this->assertSame(Storage::disk('public')->url('organisation/logo-0123456789.png'), $seo['image']);
        $this->assertSame('summary', $seo['twitter_card']);

        $this->assertSame('Site description', app(PageSeo::class)->for($this->page(''))['description']);
    }

    public function test_the_meta_partial_renders_the_tags(): void
    {
        $html = view('seo.meta', ['seo' => app(PageSeo::class)->for($this->page('<p>Hi & welcome</p>'))])->render();

        $this->assertStringContainsString('<title>About | ESN Czech Republic</title>', $html);
        $this->assertStringContainsString('<meta name="description" content="Hi &amp; welcome">', $html);
        $this->assertStringContainsString('<link rel="canonical" href="https://esn.test/about">', $html);
        $this->assertStringContainsString('<meta name="twitter:site" content="@esn_cz">', $html);
        $this->assertStringContainsString('<meta property="og:site_name" content="ESN Czech Republic">', $html);
    }

    /**
     * @param  array<string, mixed>  $seo
     */
    public function test_the_first_image_and_the_text_come_from_any_block_in_order(): void
    {
        $team = Media::withoutEvents(fn (): Media => Media::query()->create([
            'disk' => 'public', 'directory' => 'media', 'visibility' => 'public', 'name' => 'team', 'path' => 'media/team.webp',
            'width' => 1200, 'height' => 630, 'size' => 1000, 'type' => 'image/webp', 'ext' => 'webp', 'alt' => 'Our team',
        ]));
        $page = new Page(['title' => 'About', 'slug' => 'about', 'content' => [
            ['type' => 'rich_text', 'data' => ['body' => '<p>Intro without images</p>']],
            ['type' => 'text_image', 'data' => ['body' => '<p>Who we are</p>', 'image_id' => $team->id, 'image_position' => 'left']],
            ['type' => 'rich_text', 'data' => ['body' => '<img src="/storage/media/later.webp">']],
        ]]);

        $seo = app(PageSeo::class)->for($page);

        $this->assertSame('https://esn.test'.Storage::disk('public')->url('media/team.webp'), $seo['image']);
        $this->assertSame('Intro without images Who we are', $seo['description']);
    }

    private function page(string $html, array $seo = []): Page
    {
        return new Page([
            'title' => 'About',
            'slug' => 'about',
            'content' => [['type' => 'rich_text', 'data' => ['body' => $html]]],
            'seo' => $seo,
        ]);
    }
}

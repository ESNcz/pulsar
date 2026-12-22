<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Enums\PageStatus;
use App\Models\Media;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PartnerCategory;
use App\Support\Navigation\Homepage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PageFrontendTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        config(['pulsar.installed' => true, 'app.url' => 'https://esn.test']);
    }

    public function test_a_published_page_renders_its_blocks_and_seo_tags(): void
    {
        $team = $this->media();
        $this->page('About us', 'about-us', [
            ['type' => 'rich_text', 'data' => ['body' => '<h2>Who we are</h2><p style="text-align: center">Students helping students.</p><script>alert(1)</script>']],
            ['type' => 'image', 'data' => ['image_id' => $team->id, 'alt' => null, 'caption' => 'Welcome week', 'link' => 'https://esncard.org', 'width' => 'full']],
            ['type' => 'text_image', 'data' => ['body' => '<p>Join the team</p>', 'image_id' => null, 'image_position' => 'left']],
            ['type' => 'rich_text', 'data' => ['body' => '<p></p>']],
        ]);

        $this->get('/about-us')
            ->assertOk()
            ->assertSee('<title>About us | ', false)
            ->assertSee('<link rel="canonical" href="https://esn.test/about-us">', false)
            ->assertSee(['Who we are', 'Students helping students.', 'Welcome week', 'Join the team'])
            ->assertSee('style="text-align: center"', false)
            ->assertSee('alt="Team photo"', false)
            ->assertSee('href="https://esncard.org"', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Draft preview');
    }

    public function test_drafts_are_hidden_from_visitors_and_previewed_by_admins(): void
    {
        $this->page('Trips', 'trips', [['type' => 'rich_text', 'data' => ['body' => '<p>Prague by night</p>']]], PageStatus::Draft);

        $this->get('/trips')->assertNotFound();

        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar')
            ->get('/trips')
            ->assertOk()
            ->assertSee(['Draft preview', 'Prague by night', '/admin/pages/'])
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_the_title_can_be_hidden(): void
    {
        $this->page('Welcome week', 'welcome-week', [['type' => 'rich_text', 'data' => ['body' => '<p>Programme</p>']]]);
        Page::query()->where('slug', 'welcome-week')->update(['show_title' => false]);

        $this->get('/welcome-week')
            ->assertOk()
            ->assertSee('<title>Welcome week | ', false)
            ->assertSee('<header class="sr-only">', false);
    }

    public function test_the_homepage_is_served_at_the_root_only(): void
    {
        $this->get('/')->assertOk()->assertHeader('X-Robots-Tag', 'noindex')->assertSee('data-site-header', false)->assertDontSee('<h1', false);

        $home = $this->page('Welcome', 'welcome', [['type' => 'rich_text', 'data' => ['body' => '<p>Hello Erasmus</p>']]]);
        Homepage::current()->set($home);

        $this->get('/')
            ->assertOk()
            ->assertSee('Hello Erasmus')
            ->assertSee('<link rel="canonical" href="https://esn.test/">', false);
        $this->get('/welcome')->assertRedirect('/')->assertStatus(301);
    }

    public function test_reserved_and_unknown_addresses_are_not_pages(): void
    {
        $this->get('/missing')->assertNotFound();
        $this->get('/About')->assertNotFound();
        $this->get('/admin')->assertRedirect();
    }

    public function test_a_collection_shows_page_numbers(): void
    {
        $this->partners(5);
        $this->page('Partners', 'partners', [$this->collection('pages', perPage: 2)]);

        $this->get('/partners')->assertOk()->assertSee(['Partner 1', 'Partner 2'])->assertDontSee('Partner 3')->assertSee('aria-label="Page 3"', false);
        $this->get('/partners?page=3')->assertOk()->assertSee('Partner 5')->assertDontSee('Partner 4');
        $this->get('/partners?page=4')->assertNotFound();
    }

    public function test_each_collection_on_a_page_pages_on_its_own(): void
    {
        $this->partners(5);
        $this->page('Partners', 'partners', [$this->collection('pages', perPage: 2, layout: 'logos'), $this->collection('pages', perPage: 2)]);

        $html = $this->get('/partners?page2=3')->assertOk()->getContent();

        $this->assertStringContainsString('id="collection-2"', $html);
        // The first collection stays on its first page; the second shows its third, and its links keep ?page2=.
        $this->assertMatchesRegularExpression('/id="collection-1".*Partner 1.*id="collection-2".*Partner 5/s', $html);
        $this->assertStringContainsString('/partners?page2=2"', $html);
    }

    public function test_load_more_keeps_the_loaded_pages(): void
    {
        $this->partners(5);
        $this->page('Partners', 'partners', [$this->collection('load_more', perPage: 2), $this->collection('none', perPage: 1)]);

        $this->get('/partners')->assertOk()->assertSee('Load more')->assertSee('/partners?page=2"', false)->assertDontSee('#collection-1', false)->assertDontSee('Partner 3');
        $this->get('/partners?page=2')->assertOk()->assertSee(['Partner 3', 'Partner 4'])->assertDontSee('Partner 5');
        $this->get('/partners?page=3')->assertOk()->assertSee('Partner 5')->assertDontSee('Load more');
    }

    public function test_partner_layouts_link_to_the_partners_page(): void
    {
        $category = PartnerCategory::query()->create(['name' => 'Sightseeing']);
        $partner = Partner::query()->create(['name' => 'Time Travels', 'description' => '<p>Discounts on <strong>bus</strong> tickets for ESNcard holders.</p>', 'links' => [['label' => 'Website', 'url' => 'https://timetravels.cz']]]);
        $partner->categories()->attach($category);

        $this->page('Logos', 'logos', [$this->collection('none', perPage: 10, layout: 'logos')]);
        $this->page('Cards', 'cards', [$this->collection('none', perPage: 10, layout: 'cards')]);

        foreach (['/logos', '/cards'] as $url) {
            $this->get($url)->assertSee(['Time Travels', '/partners/time-travels"'], false)->assertDontSee('https://timetravels.cz');
        }
        $this->get('/logos')->assertDontSee('Discounts on');
        $this->get('/cards')->assertSee(['Discounts on bus', 'More'])->assertDontSee('Sightseeing');
    }

    public function test_a_partner_has_its_own_page(): void
    {
        $category = PartnerCategory::query()->create(['name' => 'Travel']);
        $partner = Partner::query()->create(['name' => 'Time Travels', 'description' => '<p>Discounts on <strong>bus</strong> tickets.</p><script>alert(1)</script>', 'links' => [['label' => 'Book a ticket', 'url' => 'https://timetravels.cz']]]);
        $partner->categories()->attach($category);
        $twin = Partner::query()->create(['name' => 'Time Travels']);

        $this->assertSame(['time-travels', 'time-travels-2'], [$partner->slug, $twin->slug]);

        $this->get('/partners/time-travels')
            ->assertOk()
            ->assertSee('<title>Time Travels | ', false)
            ->assertSee('<link rel="canonical" href="https://esn.test/partners/time-travels">', false)
            ->assertSee(['Travel', '<strong>bus</strong>', 'href="https://timetravels.cz"', 'Book a ticket'], false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('Edit partner');
        $this->get('/partners/unknown')->assertNotFound();
    }

    public function test_draft_partners_are_hidden_from_visitors_and_previewed_by_admins(): void
    {
        Partner::query()->create(['name' => 'Coming Soon', 'status' => PageStatus::Draft]);
        Partner::query()->create(['name' => 'Time Travels']);
        $this->page('Partners', 'partners', [$this->collection('none', perPage: 10)]);

        $this->get('/partners')->assertSee('Time Travels')->assertDontSee('Coming Soon');
        $this->get('/partners/coming-soon')->assertNotFound();

        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar')
            ->get('/partners/coming-soon')
            ->assertOk()
            ->assertSee(['Draft preview', 'Coming Soon'])
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_the_styleguide_is_only_for_admins_outside_local(): void
    {
        $this->get('/styleguide')->assertNotFound();

        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar')
            ->get('/styleguide')
            ->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex');
    }

    /**
     * @param  list<array<string, mixed>>  $content
     */
    private function page(string $title, string $slug, array $content, PageStatus $status = PageStatus::Published): Page
    {
        return Page::query()->create(['title' => $title, 'slug' => $slug, 'status' => $status, 'content' => $content]);
    }

    private function media(): Media
    {
        return Media::withoutEvents(fn (): Media => Media::query()->create([
            'disk' => 'public', 'directory' => 'media', 'visibility' => 'public', 'name' => 'team', 'path' => 'media/team.webp',
            'width' => 1200, 'height' => 630, 'size' => 1000, 'type' => 'image/webp', 'ext' => 'webp', 'alt' => 'Team photo',
        ]));
    }

    private function partners(int $count): void
    {
        foreach (range(1, $count) as $number) {
            Partner::query()->create(['name' => "Partner {$number}", 'sort' => $number, 'links' => [['label' => 'Website', 'url' => "https://partner{$number}.cz"]]]);
        }
    }

    /**
     * @return array{type: string, data: array<string, mixed>}
     */
    private function collection(string $paging, int $perPage, string $layout = 'cards'): array
    {
        return ['type' => 'collection', 'data' => ['source' => 'partners', 'partners' => ['categories' => [], 'layout' => $layout], 'per_page' => $perPage, 'paging' => $paging]];
    }
}

<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Enums\PageStatus;
use App\Models\ContentCollection;
use App\Models\Media;
use App\Models\Page;
use App\Support\Navigation\Homepage;
use App\Support\Pages\CustomCss;
use App\Support\Pages\HtmlExamples;
use App\Support\Pages\PageBlocks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
            ['type' => 'image', 'data' => ['image_id' => $team->id, 'alt' => 'From before blocks lost this field', 'caption' => 'Welcome week', 'link' => 'https://esncard.org', 'width' => 'full']],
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
        $this->page('Partners', 'partners', [$this->collection('pages', perPage: 2, template: 'logos'), $this->collection('pages', perPage: 2)]);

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

    public function test_collection_templates_link_to_the_entrys_page(): void
    {
        $partners = $this->partnersCollection();
        $entry = $partners->entries()->create(['title' => 'Time Travels', 'status' => PageStatus::Published, 'content' => [['type' => 'rich_text', 'data' => ['body' => '<p>Discounts on <strong>bus</strong> tickets for ESNcard holders.</p>']]]]);
        $entry->tags()->attach($partners->tags()->create(['name' => 'Sightseeing']));

        foreach (['logos', 'cards', 'list'] as $template) {
            $this->page($template, $template, [$this->collection('none', perPage: 10, template: $template)]);
            $this->get("/{$template}")->assertSee(['Time Travels', '/partners/time-travels"'], false);
        }

        $this->get('/logos')->assertDontSee('Discounts on');
        $this->get('/cards')->assertSee(['Discounts on bus', 'More'])->assertDontSee('Sightseeing');
        $this->get('/list')->assertSee(['Discounts on bus', 'Sightseeing']);

        $entry->update(['summary' => 'Cheap trips']);
        $this->get('/cards')->assertSee('Cheap trips')->assertDontSee('Discounts on');

        // Any length: whole on the entry's page, cut in lists and search results.
        $entry->update(['summary' => str_repeat("Cheap trips\n", 50).'The very end']);
        $this->get('/cards')->assertSee('Cheap trips Cheap trips')->assertDontSee('The very end');
        $this->get('/partners/time-travels')->assertSee('The very end')->assertSee('<meta name="description" content="Cheap trips Cheap trips', false);
    }

    public function test_images_deleted_from_the_library_leave_the_text(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/team.webp', 'image');
        Storage::disk('public')->put('media/old photo.webp', 'image');
        $media = $this->media();
        $this->page('Trips', 'trips', [['type' => 'rich_text', 'data' => ['body' => '<p>Our trips</p>'
            .'<p><a href="/team"><img src="/storage/media/team.webp"></a></p>'
            .'<p><img src="/storage/media/old%20photo.webp"></p>'
            .'<p><img src="https://elsewhere.example/storage/media/gone.webp"></p>']]]);

        $this->get('/trips')
            ->assertSee(['src="/storage/media/team.webp"', 'old%20photo.webp', 'https://elsewhere.example/storage/media/gone.webp'], false)
            ->assertSee('<meta property="og:image" content="https://esn.test/storage/media/team.webp">', false);

        $media->delete();

        $this->get('/trips')
            ->assertOk()
            ->assertSee('Our trips')
            ->assertDontSee('team.webp', false)
            ->assertDontSee('href="/team"', false)
            ->assertSee(['src="/storage/media/old%20photo.webp"', 'src="https://elsewhere.example/storage/media/gone.webp"'], false)
            ->assertSee('<meta property="og:image" content="https://esn.test/storage/media/old%20photo.webp">', false);
    }

    public function test_buttons_have_the_look_of_their_type(): void
    {
        $this->page('Join', 'join', [['type' => 'buttons', 'data' => ['buttons' => [
            ['label' => 'Sign up', 'url' => 'https://esn.example', 'type' => 'solid'],
            ['label' => 'Contact', 'url' => '/contact', 'type' => 'outline'],
            ['label' => 'Rules', 'url' => '/rules', 'type' => 'text'],
        ]]]]);

        $html = (string) $this->get('/join')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('~<a href="https://esn\.example"[^>]*bg-primary[^>]*target="_blank"~', $html);
        $this->assertMatchesRegularExpression('~<a href="/contact"[^>]*border-primary~', $html);
        $this->assertMatchesRegularExpression('~<a href="/rules"[^>]*underline~', $html);
        $this->assertDoesNotMatchRegularExpression('~<a href="/contact"[^>]*target=~', $html);
    }

    public function test_a_collection_can_show_only_some_tags(): void
    {
        $this->partners(2);
        $partners = $this->partnersCollection();
        $tag = $partners->tags()->create(['name' => 'Discounts']);
        $partners->entries()->where('slug', 'partner-2')->sole()->tags()->attach($tag);
        $this->page('Discounts', 'discounts', [$this->collection('none', perPage: 12, tags: [$tag->id])]);

        $this->get('/discounts')->assertSee('Partner 2')->assertDontSee('Partner 1');
    }

    public function test_images_in_blocks_and_rich_text_come_in_smaller_versions(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('media/team.webp', 'image');
        $media = $this->media();

        $this->page('Trips', 'trips', [
            ['type' => 'rich_text', 'data' => ['body' => '<p><img src="/storage/media/team.webp"><img src="https://elsewhere.example/photo.webp"></p>']],
            ['type' => 'image', 'data' => ['image_id' => $media->id]],
            ['type' => 'text_image', 'data' => ['body' => '<p>Trips <img src="/storage/media/team.webp"></p>', 'image_id' => $media->id]],
        ]);

        $html = (string) $this->get('/trips')->assertOk()->getContent();

        $this->assertSame(4, substr_count($html, ' srcset="'.e((string) $media->srcset()).'" sizes="'));
        $this->assertStringContainsString('<img src="https://elsewhere.example/photo.webp"', $html);
    }

    public function test_a_gallery_shows_its_images_in_order_without_deleted_ones(): void
    {
        [$first, $deleted, $last] = array_map(function (string $alt): Media {
            $media = $this->media();
            Media::withoutEvents(fn (): bool => $media->update(['alt' => $alt]));

            return $media;
        }, ['Trip to Prague', 'Gone', 'Board 2026']);
        $this->page('Photos', 'photos', [
            ['type' => 'gallery', 'data' => ['title' => 'Our trips', 'image_ids' => [$last->id, $deleted->id, $first->id]]],
            ['type' => 'gallery', 'data' => ['title' => 'Only deleted ones', 'image_ids' => [$deleted->id]]],
        ]);
        Media::withoutEvents(fn (): ?bool => $deleted->delete());

        $this->get('/photos')
            ->assertOk()
            ->assertSeeInOrder(['Our trips', 'Open image 1 of 2: Board 2026', 'Open image 2 of 2: Trip to Prague'])
            ->assertDontSee(['Gone', 'Only deleted ones']);
    }

    public function test_custom_html_is_cleaned_and_its_css_stays_in_the_block(): void
    {
        $html = '<div class="box" style="color: #2e3192" onclick="alert(1)">Buddy <b>system</b></div>'
            .'<script>alert(2)</script><iframe src="https://example.org"></iframe><a href="javascript:alert(3)">Bad link</a>';
        $this->page('Boxes', 'boxes', [
            ['type' => 'html', 'data' => ['html' => $html, 'css' => '.box { content: "}"; padding: 1rem }']],
            ['type' => 'html', 'data' => ['html' => '<p>Broken CSS</p>', 'css' => '} body { display: none } {']],
            ['type' => 'html', 'data' => ['html' => '<p>Closing tag</p>', 'css' => 'p { color: red } </style><script>alert(4)</script>']],
            ['type' => 'html', 'data' => ['html' => '<script>alert(5)</script>', 'css' => '.gone { color: red }']],
        ]);

        $this->get('/boxes')
            ->assertOk()
            ->assertSee('<div class="box" style="color: #2e3192">Buddy <b>system</b></div>', false)
            ->assertSee("<style>@scope {\n.box { content: \"}\"; padding: 1rem }\n}</style>", false)
            ->assertSee(['Broken CSS', 'Closing tag', 'Bad link'])
            ->assertDontSee(['alert(', '<iframe', 'body { display: none }', 'color: red'], false)
            ->assertSee('<meta name="description" content="Buddy system Bad link', false);
    }

    public function test_logos_ask_for_the_width_they_are_shown_at(): void
    {
        $this->partnersCollection()->entries()->create(['title' => 'Vodafone', 'slug' => 'vodafone', 'status' => PageStatus::Published, 'image_id' => $this->media()->id]);
        $this->page('Partners', 'our-partners', [$this->collection('none', perPage: 12)]);

        // 1200×630 in a box 112 px high (Cards)
        $this->get('/our-partners')->assertOk()->assertSee('sizes="min(100vw, 214px)"', false);
    }

    public function test_portraits_are_cut_around_the_focus_point(): void
    {
        $photo = $this->media();
        $photo->update(['focus_point' => '35,20']);
        $board = ContentCollection::query()->create(['name' => 'Board', 'prefix' => 'board']);
        $board->entries()->create(['title' => 'Anna', 'summary' => 'President', 'status' => PageStatus::Published, 'image_id' => $photo->id]);
        $board->entries()->create(['title' => 'Without photo', 'status' => PageStatus::Published]);
        $this->page('Board', 'team', [['type' => 'collection', 'data' => ['collection' => $board->id, 'template' => 'portraits', 'per_page' => 12, 'paging' => 'none']]]);

        $this->get('/team')
            ->assertOk()
            ->assertSee(['media/team.webp', 'object-position: 35% 20%', 'Anna', 'President', 'Without photo'], false);
    }

    public function test_a_banner_starts_the_homepage_and_is_its_heading(): void
    {
        $photo = $this->media();
        $photo->update(['focus_point' => '35,20']);
        $banner = ['type' => 'banner', 'data' => ['seconds' => 7, 'slides' => [
            ['title' => 'ESN Czech Republic', 'text' => 'Your Erasmus starts <here>.', 'link' => null, 'image_id' => $photo->id],
        ]]];
        $page = $this->page('Home', 'home', [$banner, $banner, ['type' => 'banner', 'data' => ['slides' => []]]]);

        // A page with a visible title keeps it as the heading.
        $html = (string) $this->get('/home')->assertOk()->getContent();
        $this->assertSame([1, 2], [substr_count($html, '<h1'), substr_count($html, '<h2 class="font-display text-display')]);

        Homepage::current()->set($page);
        $html = (string) $this->get('/')
            ->assertOk()
            ->assertSee(['object-position: 35% 20%', 'alt="Team photo"', 'Your Erasmus starts &lt;here&gt;.'], false)
            ->assertSee('<meta name="description" content="Your Erasmus starts', false)
            ->assertDontSee('data-slideshow=', false)
            ->getContent();
        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('~<h1[^>]*>\s*ESN Czech Republic\s*</h1>~', $html);
        $this->assertMatchesRegularExpression('~property="og:image" content="[^"]*media/team\.webp~', $html);
    }

    public function test_a_banner_with_several_slides_shows_them_as_links(): void
    {
        $photo = $this->media();
        $photo->update(['focus_point' => '35,20']);
        $page = $this->page('Home', 'home', [['type' => 'banner', 'data' => ['seconds' => 1, 'slides' => [
            ['title' => 'Welcome week', 'text' => 'Meet everyone', 'link' => '/events', 'image_id' => $photo->id],
            ['title' => 'ESNcard', 'text' => null, 'link' => 'https://esncard.org', 'image_id' => null],
            ['title' => 'Unsafe', 'text' => null, 'link' => 'javascript:alert(1)', 'image_id' => null],
            ['title' => null, 'text' => 'No title'],
        ]]]]);
        Homepage::current()->set($page);

        $html = (string) $this->get('/')
            ->assertOk()
            ->assertSee(['object-position: 35% 20%', 'data-slideshow="3"', 'aria-label="3 of 3"', '<meta name="description" content="Meet everyone">'], false)
            ->assertDontSee(['javascript:alert', 'No title'], false)
            ->getContent();

        $this->assertSame(1, substr_count($html, '<h1'));
        $this->assertMatchesRegularExpression('~<h1[^>]*>\s*<a href="/events"[^>]*>Welcome week</a>~', $html);
        $this->assertMatchesRegularExpression('~<a href="https://esncard\.org"[^>]*target="_blank"~', $html);
        $this->assertMatchesRegularExpression('~property="og:image" content="[^"]*media/team\.webp~', $html);
        $this->assertSame(3, substr_count($html, 'data-slideshow-dot'));

        $page->update(['content' => [['type' => 'banner', 'data' => ['slides' => [['title' => 'Alone']]]]]]);
        $this->get('/')->assertOk()->assertSee('Alone')->assertDontSee('data-slideshow-dot', false);
    }

    public function test_an_entry_has_its_own_page(): void
    {
        $logo = $this->media();
        $partners = $this->partnersCollection();
        $entry = $partners->entries()->create(['title' => 'Time Travels', 'status' => PageStatus::Published, 'image_id' => $logo->id, 'date' => '2026-12-01', 'content' => [
            ['type' => 'rich_text', 'data' => ['body' => '<p>Discounts on <strong>bus</strong> tickets.</p><script>alert(1)</script>']],
            ['type' => 'buttons', 'data' => ['buttons' => [['label' => 'Book a ticket', 'url' => 'https://timetravels.cz'], ['label' => 'Bad', 'url' => 'javascript:alert(1)']]]],
        ]]);
        $entry->tags()->attach($partners->tags()->create(['name' => 'Travel']));
        $twin = $partners->entries()->create(['title' => 'Time Travels']);

        $this->assertSame(['time-travels', 'time-travels-2'], [$entry->slug, $twin->slug]);

        $this->get('/partners/time-travels')
            ->assertOk()
            ->assertSee('<title>Time Travels | ', false)
            ->assertSee('<link rel="canonical" href="https://esn.test/partners/time-travels">', false)
            ->assertSee('<meta name="description" content="Discounts on bus tickets.">', false)
            ->assertSee(['media/team.webp', 'Travel', '<strong>bus</strong>', 'href="https://timetravels.cz"', 'Book a ticket'], false)
            ->assertDontSee('alert(1)', false)
            // Partners are ordered by hand: a leftover date is not shown.
            ->assertDontSee('1 December 2026');
        $this->get('/partners/unknown')->assertNotFound();
        $this->get('/board/time-travels')->assertNotFound();
        $this->get('/partners')->assertNotFound();

        $partners->update(['order_by' => 'date']);
        $this->get('/partners/time-travels')->assertSee('1 December 2026');
    }

    public function test_the_collection_chooses_the_layout_of_its_entries(): void
    {
        $news = ContentCollection::query()->create(['name' => 'News', 'prefix' => 'news', 'order_by' => 'date']);
        $entry = $news->entries()->create(['title' => 'Welcome week', 'status' => PageStatus::Published, 'image_id' => $this->media()->id,
            'date' => '2020-10-08', 'summary' => 'In short', 'content' => [['type' => 'rich_text', 'data' => ['body' => '<p>Programme</p>']]]]);
        $entry->tags()->attach($news->tags()->create(['name' => 'Students']));
        $page = fn (string $layout): string => tap($news)->update(['layout' => $layout])
            ? (string) str((string) $this->get('/news/welcome-week')->assertOk()->assertSee('Programme')->getContent())->between('<article', '</article>')
            : '';

        $standard = $page('standard');
        foreach (['<h1', '8 October 2020', 'media/team.webp', 'Students', 'In short'] as $part) {
            $this->assertStringContainsString($part, $standard);
        }

        $banner = $page('logo_banner');
        foreach (['bg-esn-dark-blue', '<h1', '8 October 2020', 'media/team.webp', 'Students'] as $part) {
            $this->assertStringContainsString($part, $banner);
        }
        $this->assertStringNotContainsString('In short', $banner);

        $article = $page('article');
        $this->assertStringContainsString('Thursday, 8 October 2020', $article);
        foreach (['media/team.webp', 'Students', 'In short'] as $part) {
            $this->assertStringNotContainsString($part, $article);
        }

        foreach ([$standard, $banner, $article] as $html) {
            $this->assertSame(1, substr_count($html, '<h1'));
        }
    }

    public function test_draft_entries_are_hidden_from_visitors_and_previewed_by_admins(): void
    {
        $partners = $this->partnersCollection();
        $partners->entries()->create(['title' => 'Coming Soon']);
        $this->partners(1);
        $this->page('Partners', 'partners', [$this->collection('none', perPage: 10)]);

        $this->get('/partners')->assertSee('Partner 1')->assertDontSee('Coming Soon');
        $this->get('/partners/coming-soon')->assertNotFound();

        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar')
            ->get('/partners/coming-soon')
            ->assertOk()
            ->assertSee(['Draft preview', 'Coming Soon', "/admin/collections/{$partners->id}/entries/"])
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertHeader('X-Robots-Tag', 'noindex');
    }

    public function test_the_styleguide_is_public_but_hidden_from_search_engines(): void
    {
        foreach (['/styleguide' => 200, '/styleguide/custom-html' => 200, '/styleguide/errors/404' => 404] as $path => $status) {
            $this->get($path)->assertStatus($status)->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        }

        $this->get('/sitemap.xml')->assertDontSee('styleguide');
    }

    public function test_the_colours_named_for_custom_html_are_those_of_the_site(): void
    {
        $css = (string) file_get_contents(resource_path('css/app.css'));
        $page = (string) $this->get('/styleguide/custom-html')->assertOk()->getContent();
        preg_match_all('/(--color-[a-z-]+)<br><span[^>]*>(#[0-9a-f]{6})/', $page, $colours, PREG_SET_ORDER);

        $this->assertCount(14, $colours);
        // The primary colour is the ESN dark blue.
        $this->assertStringContainsString('--color-primary: var(--color-esn-dark-blue);', $css);

        foreach ($colours as [, $name, $hex]) {
            $name = $name === '--color-primary' ? '--color-esn-dark-blue' : $name;
            $this->assertStringContainsString("{$name}: {$hex};", $css);
        }
    }

    public function test_the_styleguide_waits_for_the_setup(): void
    {
        config(['pulsar.installed' => false]);

        $this->get('/styleguide')->assertRedirect('/setup');
    }

    public function test_the_custom_html_examples_work_as_shown(): void
    {
        $this->media();
        $examples = HtmlExamples::all(withPhoto: true);
        $this->assertContains('Text on a photo', array_column($examples, 'title'));

        foreach ($examples as $example) {
            preg_match_all('/<[a-z][^>]*>/', $example['html'], $tags);
            $clean = PageBlocks::html($example['html']);

            foreach ($tags[0] as $tag) {
                $this->assertStringContainsString($tag, $clean, $example['title']);
            }

            $this->assertNull(CustomCss::problem((string) $example['css']), $example['title']);
        }

        // The photo may not be on any public page, so visitors do not see it.
        $this->get('/styleguide/custom-html')->assertOk()->assertSee('Info box')->assertDontSee('/storage/media/team.webp');

        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar')
            ->get('/styleguide/custom-html')
            ->assertOk()
            ->assertSee('<div class="notice">', false)
            ->assertSee('<div class="notice">')
            ->assertSee('/storage/media/team.webp');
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

    private function partnersCollection(): ContentCollection
    {
        return ContentCollection::query()->firstOrCreate(['prefix' => 'partners'], ['name' => 'Partners']);
    }

    private function partners(int $count): void
    {
        foreach (range(1, $count) as $number) {
            $this->partnersCollection()->entries()->create(['title' => "Partner {$number}", 'status' => PageStatus::Published]);
        }
    }

    /**
     * @param  list<int>  $tags
     * @return array{type: string, data: array<string, mixed>}
     */
    private function collection(string $paging, int $perPage, string $template = 'cards', array $tags = []): array
    {
        return ['type' => 'collection', 'data' => ['collection' => $this->partnersCollection()->id, 'tags' => $tags, 'template' => $template, 'per_page' => $perPage, 'paging' => $paging]];
    }
}

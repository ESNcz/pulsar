<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Enums\PageStatus;
use App\Filament\Blocks\ButtonsBlock;
use App\Filament\Blocks\ImageBlock;
use App\Filament\Blocks\PageBlocks;
use App\Filament\Blocks\RichTextBlock;
use App\Filament\Blocks\TextImageBlock;
use App\Filament\Pages\SeoSettings;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Media;
use App\Models\Page;
use App\Support\SiteSettings;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar');
    }

    public function test_admin_pages_render(): void
    {
        $page = Page::query()->create(['title' => 'About', 'slug' => 'about']);

        $this->get('/admin/pages')->assertOk()->assertSee('About');
        Livewire::test(ListPages::class)
            ->assertTableActionHasUrl('openOnSite', url('/about'), $page)
            ->assertSeeHtml('href="'.e(url("/admin/pages/{$page->id}/edit")).'"');
        $this->get('/admin/pages/create')->assertOk();
        $this->get("/admin/pages/{$page->id}/edit")->assertOk();
        $this->get('/admin/settings/seo')->assertOk()->assertSee('form="form"', false);
    }

    public function test_a_page_is_created_with_a_slug_from_its_title(): void
    {
        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'About Us'])
            ->assertSchemaStateSet(['slug' => 'about-us'])
            ->fillForm([
                'content' => [['type' => 'rich_text', 'data' => ['body' => '<p>Hello</p>']]],
                'status' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $page = Page::query()->sole();
        $this->assertSame('about-us', $page->slug);
        $this->assertSame(PageStatus::Published, $page->status);
        $this->assertStringContainsString('Hello', $page->contentHtml());
    }

    public function test_image_blocks_keep_their_settings_and_check_links(): void
    {
        $team = Media::withoutEvents(fn (): Media => Media::query()->create([
            'disk' => 'public', 'directory' => 'media', 'visibility' => 'public', 'name' => 'team', 'path' => 'media/team.webp',
            'width' => 1200, 'height' => 630, 'size' => 1000, 'type' => 'image/webp', 'ext' => 'webp',
        ]));
        $page = Page::query()->create(['title' => 'Team', 'slug' => 'team', 'content' => [
            ['type' => 'image', 'data' => ['image_id' => $team->id, 'caption' => 'Our team', 'link' => '/events', 'width' => 'full']],
            ['type' => 'text_image', 'data' => ['body' => '<p>Who we are</p>', 'image_id' => $team->id, 'image_position' => 'left']],
        ]]);

        $edit = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $blocks = array_keys($edit->get('data.content'));
        $edit->assertSee('This image has no alternative text');
        $team->update(['alt' => 'Our team']);
        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->assertDontSee('This image has no alternative text');

        $edit->call('save')->assertHasNoFormErrors();

        $content = array_values($page->refresh()->content);
        $this->assertSame(['image', 'text_image'], array_column($content, 'type'));
        $this->assertSame([$team->id, '/events', 'full'], [$content[0]['data']['image_id'], $content[0]['data']['link'], $content[0]['data']['width']]);
        $this->assertSame([$team->id, 'left'], [$content[1]['data']['image_id'], $content[1]['data']['image_position']]);
        $this->assertStringContainsString('Who we are', $page->contentHtml());

        // Text and image: both parts are optional.
        $edit->set("data.content.{$blocks[1]}.data.image_id", [])
            ->set("data.content.{$blocks[1]}.data.body", null)
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertNull(array_values($page->refresh()->content)[1]['data']['image_id']);

        $edit->set("data.content.{$blocks[0]}.data.link", 'javascript:alert(1)')
            ->call('save')
            ->assertHasFormErrors(["content.{$blocks[0]}.data.link" => 'in']);
    }

    public function test_the_slug_must_be_valid_unique_and_not_reserved(): void
    {
        Page::query()->create(['title' => 'Taken', 'slug' => 'taken']);

        foreach (['Bad Slug' => 'regex', 'admin' => 'not_in', 'taken' => 'unique'] as $slug => $rule) {
            Livewire::test(CreatePage::class)
                ->fillForm(['title' => 'Page', 'slug' => $slug])
                ->call('create')
                ->assertHasFormErrors(['slug' => $rule]);
        }
    }

    public function test_a_page_can_be_edited_and_unpublished(): void
    {
        $page = Page::query()->create(['title' => 'About', 'slug' => 'about', 'status' => PageStatus::Published]);

        Livewire::test(EditPage::class, ['record' => $page->id])
            ->assertSchemaStateSet(['status' => true])
            ->fillForm(['status' => false, 'seo' => ['title' => 'Who we are']])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame(PageStatus::Draft, $page->status);
        $this->assertSame('Who we are', $page->seoValue('title'));
        $this->assertSame(0, Page::query()->published()->count());

        Livewire::test(EditPage::class, ['record' => $page->id])
            ->assertSchemaStateSet(['status' => false]);
    }

    public function test_the_list_filters_by_status(): void
    {
        $draft = Page::query()->create(['title' => 'Draft', 'slug' => 'draft']);
        $live = Page::query()->create(['title' => 'Live', 'slug' => 'live', 'status' => PageStatus::Published]);

        Livewire::test(ListPages::class)
            ->filterTable('status', PageStatus::Published->value)
            ->assertCanSeeTableRecords([$live])
            ->assertCanNotSeeTableRecords([$draft]);
    }

    public function test_seo_settings_are_saved(): void
    {
        Livewire::test(SeoSettings::class)
            ->fillForm(['keywords' => 'erasmus, czech', 'noindex' => true])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('erasmus, czech', app(SiteSettings::class)->get('seo.keywords'));

        Livewire::test(SeoSettings::class)
            ->assertSchemaStateSet(['keywords' => 'erasmus, czech', 'noindex' => true]);
    }

    public function test_a_banner_asks_for_an_interval_only_with_several_slides(): void
    {
        $slide = fn (?string $title, ?string $link = null): array => ['title' => $title, 'text' => null, 'link' => $link, 'image_id' => []];
        $form = fn (array $slides, int $seconds): Testable => Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Home', 'slug' => 'home', 'content' => [
                ['type' => 'banner', 'data' => ['seconds' => $seconds, 'slides' => $slides]],
            ]]);

        $form([$slide(null)], 7)->call('create')->assertHasFormErrors();
        $form([$slide('Events', 'javascript:alert(1)')], 7)->call('create')->assertHasFormErrors();
        $form([$slide('Events'), $slide('Trips')], 1)->assertSee('Seconds per slide')->call('create')->assertHasFormErrors();
        $form([$slide('Events', '/events')], 7)->assertDontSee('Seconds per slide')->call('create')->assertHasNoFormErrors();

        $data = Page::query()->sole()->content[0]['data'];
        $this->assertSame([7, '/events'], [(int) $data['seconds'], array_values($data['slides'])[0]['link']]);
    }

    public function test_blocks_show_their_type_in_the_picker_and_a_preview_once_added(): void
    {
        $block = RichTextBlock::make();

        $this->assertSame('Rich text', $block->getLabel());
        $this->assertSame('Rich text · Welcome to ESN Czech Republic', $block->getLabel(['body' => '<h2>Welcome</h2><p>to <b>ESN</b> Czech Republic</p>']));
        // While the form is open the editor holds TipTap JSON.
        $this->assertSame('Text and image · Who we are', TextImageBlock::make()->getLabel(['body' => [
            'type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Who we are']]]],
        ]]));
        $this->assertSame(['Basics', 'Advanced', 'Collections'], array_keys(PageBlocks::blocks()));
        $this->assertSame([RichTextBlock::class, ImageBlock::class, ButtonsBlock::class], PageBlocks::blocks()['Basics']);
    }

    public function test_a_gallery_keeps_the_order_of_its_images_and_reminds_of_missing_texts(): void
    {
        [$first, $second] = array_map(fn (string $name): Media => Media::withoutEvents(fn (): Media => Media::query()->create([
            'disk' => 'public', 'directory' => 'media', 'visibility' => 'public', 'name' => $name, 'path' => "media/{$name}.webp",
            'width' => 1200, 'height' => 630, 'size' => 1000, 'type' => 'image/webp', 'ext' => 'webp', 'alt' => $name === 'first' ? 'Team' : null,
        ])), ['first', 'second']);
        $page = Page::query()->create(['title' => 'Photos', 'slug' => 'photos', 'content' => [
            ['type' => 'gallery', 'data' => ['title' => null, 'image_ids' => [$second->id, $first->id]]],
        ]]);

        Livewire::test(EditPage::class, ['record' => $page->getKey()])
            ->assertSee('1 image without alternative text')
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$second->id, $first->id], $page->refresh()->content[0]['data']['image_ids']);
    }

    public function test_custom_html_names_what_is_left_out_and_refuses_css_that_would_leave_the_block(): void
    {
        $page = Page::query()->create(['title' => 'Boxes', 'slug' => 'boxes', 'content' => [
            ['type' => 'html', 'data' => ['html' => '<div class="box">Buddy</div><style>p {}</style><script></script>', 'css' => 'h2 { color: red } }']],
        ]]);
        $form = Livewire::test(EditPage::class, ['record' => $page->getKey()])
            ->assertSee('Not shown on the website: <style> and <script>. CSS belongs in the field below.');
        $css = 'data.content.'.array_key_first($form->get('data.content')).'.data.css';

        $form->call('save')->assertHasErrors($css);

        foreach (['h2 { color: red', '</style>', 'a { background: url(/*) } } b { color: red } /*) }'] as $broken) {
            $form->set($css, $broken)->call('save')->assertHasErrors($css);
        }

        $valid = '@media (width < 48rem) { h2::after { content: "}\\"" } } /* } */';
        $form->set($css, $valid)->call('save')->assertHasNoErrors();

        $this->assertSame($valid, $page->refresh()->content[0]['data']['css']);

        // Both fields are optional; without HTML the website skips the block.
        $form->set(str_replace('.css', '.html', $css), null)->call('save')->assertHasNoErrors();
        $this->assertSame([], app(\App\Support\Pages\PageBlocks::class)->for($page->refresh(), request()));
    }

    public function test_a_block_is_added_from_the_picker_modal(): void
    {
        $addBlock = fn (string $type): TestAction => TestAction::make('addBlock')->schemaComponent('content')->arguments(['block' => $type]);

        Livewire::test(CreatePage::class)
            ->assertSee(['Add a block', 'Basics', '(3)', RichTextBlock::LABEL, RichTextBlock::DESCRIPTION, RichTextBlock::DETAILS])
            ->callAction($addBlock(RichTextBlock::NAME))
            ->assertCount('data.content', 1)
            ->callAction($addBlock('unknown'))
            ->assertCount('data.content', 1);
    }
}

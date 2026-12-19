<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Enums\PageStatus;
use App\Filament\Blocks\PageBlocks;
use App\Filament\Blocks\RichTextBlock;
use App\Filament\Pages\SeoSettings;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Support\SiteSettings;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
        $this->get('/admin/pages/create')->assertOk();
        $this->get("/admin/pages/{$page->id}/edit")->assertOk();
        $this->get('/admin/settings/seo')->assertOk();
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

    public function test_blocks_show_their_type_in_the_picker_and_a_preview_once_added(): void
    {
        $block = RichTextBlock::make();

        $this->assertSame('Rich text', $block->getLabel());
        $this->assertSame('Rich text · Welcome to ESN Czech Republic', $block->getLabel(['body' => '<h2>Welcome</h2><p>to <b>ESN</b> Czech Republic</p>']));
        $this->assertSame(['Text'], array_keys(PageBlocks::blocks()));
        $this->assertSame([RichTextBlock::class], PageBlocks::blocks()['Text']);
    }

    public function test_a_block_is_added_from_the_picker_modal(): void
    {
        $addBlock = fn (string $type): TestAction => TestAction::make('addBlock')->schemaComponent('content')->arguments(['block' => $type]);

        Livewire::test(CreatePage::class)
            ->assertSee(['Add a block', 'Text', '(1)', RichTextBlock::LABEL, RichTextBlock::DESCRIPTION])
            ->callAction($addBlock(RichTextBlock::NAME))
            ->assertCount('data.content', 1)
            ->callAction($addBlock('unknown'))
            ->assertCount('data.content', 1);
    }
}

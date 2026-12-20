<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Enums\PageStatus;
use App\Filament\Pages\Navigation;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\MenuLink;
use App\Models\Page;
use App\Support\Navigation\Homepage;
use App\Support\Navigation\MenuItem;
use App\Support\Navigation\MenuTree;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class NavigationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar');
    }

    public function test_the_navigation_is_built_from_links_in_order(): void
    {
        $about = $this->link($this->page('About'), order: 1);
        $this->link($this->page('Team'), parent: $about);
        $this->link($this->page('Board'), parent: $about, order: -1);
        $history = $this->link($this->page('History', PageStatus::Draft), parent: $about);
        $this->link($this->page('Founders'), parent: $history);
        $this->link($this->page('Events'));
        MenuLink::query()->create(['label' => 'ESN Card', 'url' => 'https://esncard.org', 'new_tab' => true, 'sort_order' => 5]);
        MenuLink::query()->create(['label' => 'Statutes', 'url' => 'https://example.org/statutes.pdf', 'parent_id' => $about->id]);
        Homepage::current()->set($about->page);

        // The draft "History" is hidden and "Founders" takes its place; equal orders sort by label.
        $this->assertSame([
            'Events /events',
            'About / [Board /board, Founders /founders, Statutes https://example.org/statutes.pdf, Team /team]',
            'ESN Card https://esncard.org',
        ], $this->describe(MenuTree::build()));
        $this->assertTrue(MenuTree::build()[2]->newTab);

        // The admin overview keeps it.
        $this->assertStringContainsString('History /history [Founders /founders]', implode(' ', $this->describe(MenuTree::build(withHidden: true))));
    }

    public function test_links_move_up_when_their_parent_link_or_page_is_deleted(): void
    {
        $about = $this->link($this->page('About'));
        $team = $this->link($this->page('Team'), parent: $about);
        $board = $this->link($this->page('Board'), parent: $team);
        $join = MenuLink::query()->create(['label' => 'Join', 'url' => 'https://example.org/join', 'parent_id' => $team->id]);

        $team->delete();

        $this->assertSame($about->id, $board->fresh()->parent_id);
        $this->assertSame($about->id, $join->fresh()->parent_id);
        $this->assertNotNull(Page::query()->where('slug', 'team')->first(), 'the page stays');

        $about->page->delete();

        $this->assertNull(MenuLink::query()->find($about->id));
        $this->assertNull($board->fresh()->parent_id);
        $this->assertSame(['Board /board', 'Join https://example.org/join'], $this->describe(MenuTree::build()));
    }

    public function test_a_page_adds_and_removes_its_own_link_but_never_under_itself(): void
    {
        $about = $this->link($this->page('About'));
        $team = $this->link($this->page('Team'), parent: $about);
        $this->link($this->page('Board'), parent: $team);

        Livewire::test(CreatePage::class)
            ->fillForm(['title' => 'Contact', 'navigation' => ['show' => true, 'parent_id' => $about->id, 'label' => 'Write to us', 'sort_order' => 3]])
            ->call('create')
            ->assertHasNoFormErrors();

        $contact = Page::query()->where('slug', 'contact')->sole();
        $this->assertSame(['parent_id' => $about->id, 'label' => 'Write to us', 'sort_order' => 3], $contact->menuLink->only(['parent_id', 'label', 'sort_order']));
        $this->assertArrayNotHasKey('navigation', $contact->getAttributes());

        // Team's own link and the one under it are not offered as its parent.
        Livewire::test(EditPage::class, ['record' => $team->page_id])
            ->assertSchemaStateSet(['navigation.show' => true, 'navigation.parent_id' => $about->id])
            ->assertFormFieldExists('navigation.parent_id', fn ($field): bool => array_keys($field->getOptions()) === [$about->id, $contact->menuLink->id]);

        Livewire::test(EditPage::class, ['record' => $contact->id])
            ->fillForm(['navigation.show' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($contact->fresh()->menuLink);
    }

    public function test_the_homepage_is_set_from_the_pages_list_and_stays_published(): void
    {
        $about = $this->page('About');
        $news = $this->page('News');
        $draft = $this->page('Draft', PageStatus::Draft);

        Livewire::test(ListPages::class)
            ->assertActionHidden(TestAction::make('setAsHomepage')->table($draft))
            ->callAction(TestAction::make('setAsHomepage')->table($about))
            ->assertNotified('"About" is now the homepage')
            ->assertActionHidden(TestAction::make('setAsHomepage')->table($about))
            ->assertSee('Homepage');

        $this->assertTrue(Homepage::current()->is($about));

        Livewire::test(EditPage::class, ['record' => $about->getKey()])
            ->fillForm(['status' => false])
            ->call('save')
            ->assertHasFormErrors(['status']);

        Livewire::test(EditPage::class, ['record' => $about->getKey()])
            ->assertActionHidden(TestAction::make('delete'));

        Livewire::test(ListPages::class)
            ->selectTableRecords([$about->id, $news->id])
            ->callAction(TestAction::make('delete')->table()->bulk());

        $this->assertNotNull($about->fresh());
        $this->assertNull($news->fresh());
    }

    public function test_the_navigation_page_sets_the_homepage_and_manages_links(): void
    {
        $about = $this->link($this->page('About'));
        $this->link($this->page('Team', PageStatus::Draft), parent: $about);
        $contact = $this->page('Contact');

        $this->get('/admin/settings/navigation')
            ->assertOk()
            ->assertSee(['About', 'Team', 'draft – hidden from visitors'])
            ->assertDontSee('Save homepage');

        $component = Livewire::test(Navigation::class)
            ->fillForm(['homepage_id' => $about->page_id])
            ->assertNotified('"About" is now the homepage');
        $this->assertTrue(Homepage::current()->is($about->page));

        $component
            ->callAction(TestAction::make('create')->table(), ['target' => 'url', 'label' => 'ESN Card', 'url' => 'https://esncard.org', 'new_tab' => true, 'sort_order' => 9])
            ->assertHasNoFormErrors()
            ->callAction(TestAction::make('create')->table(), ['target' => 'page', 'page_id' => $contact->id, 'parent_id' => $about->id, 'sort_order' => 0])
            ->assertHasNoFormErrors()
            ->callAction(TestAction::make('create')->table(), ['target' => 'url', 'label' => 'Bad', 'url' => 'javascript:alert(1)', 'sort_order' => 0])
            ->assertHasFormErrors(['url']);

        $this->assertSame([
            'About / [Contact /contact]',
            'ESN Card https://esncard.org',
        ], $this->describe(MenuTree::build()));

        // Switching a link to a page drops its URL.
        $card = MenuLink::query()->where('label', 'ESN Card')->sole();
        Livewire::test(Navigation::class)->callAction(TestAction::make('edit')->table($card), ['target' => 'page', 'page_id' => $this->page('Card')->id, 'label' => null]);
        $this->assertNull($card->fresh()->url);
        $this->assertSame('Card', $card->fresh()->title);
    }

    private function page(string $title, PageStatus $status = PageStatus::Published): Page
    {
        return Page::query()->create(['title' => $title, 'slug' => strtolower($title), 'status' => $status]);
    }

    private function link(Page $page, ?MenuLink $parent = null, int $order = 0): MenuLink
    {
        return MenuLink::query()->create(['page_id' => $page->id, 'parent_id' => $parent?->id, 'sort_order' => $order]);
    }

    /**
     * "Label url [children…]" per item, for readable assertions.
     *
     * @param  list<MenuItem>  $items
     * @return list<string>
     */
    private function describe(array $items): array
    {
        return array_map(
            fn (MenuItem $item): string => "{$item->label} {$item->url}".($item->children === [] ? '' : ' ['.implode(', ', $this->describe($item->children)).']'),
            $items,
        );
    }
}

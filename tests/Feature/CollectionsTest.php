<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Enums\EntryLayout;
use App\Enums\PageStatus;
use App\Filament\Blocks\CollectionBlock;
use App\Filament\Resources\CollectionEntries\Pages\CreateEntry;
use App\Filament\Resources\CollectionEntries\Pages\EditEntry;
use App\Filament\Resources\CollectionEntries\Pages\ListEntries;
use App\Filament\Resources\Collections\Pages\CreateCollection;
use App\Filament\Resources\Collections\Pages\EditCollection;
use App\Filament\Resources\Collections\Pages\ListCollections;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\CollectionEntry;
use App\Models\CollectionTag;
use App\Models\ContentCollection;
use App\Models\Media;
use App\Models\Page;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CollectionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar');
    }

    public function test_a_collection_is_created_with_tags_and_gets_its_own_menu_item(): void
    {
        Livewire::test(CreateCollection::class)
            ->fillForm(['name' => 'Partners', 'prefix' => 'partners', 'layout' => 'logo_banner', 'tags' => [['name' => 'Discounts'], ['name' => 'Sponsors']]])
            ->call('create')
            ->assertHasNoFormErrors();

        $partners = ContentCollection::query()->sole();
        $news = $this->collection('News', 'date');
        $this->assertSame(['Discounts', 'Sponsors'], $partners->tags->pluck('name')->all());
        $this->assertSame([EntryLayout::LogoBanner, EntryLayout::Standard], [$partners->layout, $news->refresh()->layout]);

        $this->get("/admin/collections/{$partners->id}/entries")->assertOk()->assertSee('Tags and settings');

        $items = collect(Filament::getNavigation())->first(fn (NavigationGroup $group): bool => $group->getLabel() === 'Collections')?->getItems();
        $this->assertSame(
            ['News' => false, 'Partners' => true, 'Manage collections' => false],
            collect($items)->mapWithKeys(fn (NavigationItem $item): array => [$item->getLabel() => $item->isActive()])->all(),
        );
        $this->get('/admin/collections')->assertOk()->assertSee(['Partners', 'News', 'By date, newest first']);
        $this->get("/admin/collections/{$news->id}/edit")->assertOk();
    }

    public function test_a_site_without_collections_is_told_what_they_are(): void
    {
        $this->get('/admin/collections')->assertOk()->assertSee('No collections yet');
        $this->get('/admin/collections/create')->assertOk();
    }

    public function test_the_prefix_is_a_free_address_and_locked_once_there_are_entries(): void
    {
        $partners = $this->collection('Partners');

        foreach (['admin', 'partners', 'Our Partners'] as $prefix) {
            Livewire::test(CreateCollection::class)
                ->fillForm(['name' => 'Another', 'prefix' => $prefix])
                ->call('create')
                ->assertHasFormErrors(['prefix']);
        }

        Livewire::test(EditCollection::class, ['record' => $partners->id])->assertFormFieldEnabled('prefix');
        $this->entry($partners, 'Acme');
        Livewire::test(EditCollection::class, ['record' => $partners->id])->assertFormFieldDisabled('prefix');
    }

    public function test_only_an_empty_collection_can_be_deleted(): void
    {
        $partners = $this->collection('Partners');
        $empty = $this->collection('Board');
        $this->entry($partners, 'Acme');

        Livewire::test(ListCollections::class)
            ->assertActionHidden(TestAction::make(DeleteAction::class)->table($partners))
            ->callAction(TestAction::make(DeleteAction::class)->table($empty));

        $this->assertModelMissing($empty);
        $this->assertModelExists($partners);
    }

    public function test_an_entry_is_created_in_its_collection_with_tags_blocks_and_image(): void
    {
        $partners = $this->collection('Partners');
        $board = $this->collection('Board');
        $tag = $partners->tags()->create(['name' => 'Discounts']);
        $this->entry($board, 'Acme');
        $logo = Media::withoutEvents(fn (): Media => Media::query()->create([
            'disk' => 'public', 'directory' => 'media', 'visibility' => 'public', 'name' => 'acme', 'path' => 'media/acme.webp',
            'width' => 100, 'height' => 100, 'size' => 100, 'type' => 'image/webp', 'ext' => 'webp',
        ]));

        $this->get("/admin/collections/{$partners->id}/entries/create")->assertOk()->assertSee('/partners/')->assertDontSee('It does not schedule publishing');

        Livewire::test(CreateEntry::class, ['parentRecord' => $partners])
            ->fillForm(['title' => 'Acme', 'slug' => 'acme', 'summary' => '10 % off', 'tags' => [$tag->id], 'content' => [
                ['type' => 'buttons', 'data' => ['buttons' => [['label' => 'Website', 'url' => 'https://acme.example', 'type' => 'outline']]]],
            ]])
            // What Curator's media modal does after picking a file.
            ->call('callSchemaComponentMethod', 'form.image.image_id', 'updateState', [['statePath' => 'data.image_id', 'media' => [['id' => $logo->id]]]])
            ->call('create')
            ->assertHasNoFormErrors();

        $entry = $partners->entries()->sole();
        $this->assertSame(['Acme', 'acme', PageStatus::Draft, $logo->id], [$entry->title, $entry->slug, $entry->status, $entry->image_id]);
        $this->assertSame(['Discounts'], $entry->tags->pluck('name')->all());
        $this->assertSame([['label' => 'Website', 'url' => 'https://acme.example', 'type' => 'outline']], array_values(array_values($entry->content)[0]['data']['buttons']));

        // The address is taken in this collection only (Board has an "acme" too).
        Livewire::test(CreateEntry::class, ['parentRecord' => $partners])
            ->fillForm(['title' => 'Acme', 'slug' => 'acme'])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);

        $this->get("/admin/collections/{$partners->id}/entries/{$entry->id}/edit")->assertOk()->assertSee(['Image options', 'Replace', 'Remove']);
        // An entry is only found in its own collection.
        $this->get("/admin/collections/{$board->id}/entries/{$entry->id}/edit")->assertNotFound();

        Livewire::test(EditEntry::class, ['parentRecord' => $partners, 'record' => $entry->id])
            ->callAction(TestAction::make('removeImage')->schemaComponent('image'))
            ->call('save')
            ->assertHasNoFormErrors();
        $this->assertNull($entry->refresh()->image_id);
        $this->assertModelExists($logo);
    }

    public function test_a_tag_added_from_an_entry_belongs_to_its_collection(): void
    {
        $partners = $this->collection('Partners');
        $this->collection('Board')->tags()->create(['name' => 'Discounts']);

        Livewire::test(CreateEntry::class, ['parentRecord' => $partners])
            ->callAction(TestAction::make('createOption')->schemaComponent('tags'), ['name' => 'Discounts'])
            ->assertHasNoFormErrors();

        $this->assertSame(['Discounts'], $partners->tags()->pluck('name')->all());
    }

    public function test_entries_are_ordered_by_hand_by_date_or_alphabetically(): void
    {
        $partners = $this->collection('Partners');
        $first = $this->entry($partners, 'First');
        $second = $this->entry($partners, 'Second');
        $elsewhere = $this->entry($this->collection('Board'), 'Elsewhere');

        $list = Livewire::test(ListEntries::class, ['parentRecord' => $partners]);
        $this->assertTrue($list->instance()->getTable()->isReorderable());
        $list
            ->assertCanSeeTableRecords([$first, $second], inOrder: true)
            ->assertCanNotSeeTableRecords([$elsewhere])
            ->assertSee('Ordered by hand')
            ->call('reorderTable', [(string) $second->id, (string) $first->id])
            ->assertCanSeeTableRecords([$second, $first], inOrder: true);
        $this->assertSame(['Second', 'First'], $partners->publishedEntries()->pluck('title')->all());

        $news = $this->collection('News', 'date');
        $undated = $this->entry($news, 'Undated');
        $old = $this->entry($news, 'Old', ['date' => '2026-01-10']);
        $new = $this->entry($news, 'New', ['date' => '2026-12-01']);

        Livewire::test(ListEntries::class, ['parentRecord' => $news])->assertCanSeeTableRecords([$new, $old, $undated], inOrder: true);
        $this->get("/admin/collections/{$news->id}/entries/create")->assertOk()->assertSee('It does not schedule publishing');
        Livewire::test(CreateEntry::class, ['parentRecord' => $news])
            ->fillForm(['title' => 'No date', 'slug' => 'no-date', 'date' => null])
            ->call('create')
            ->assertHasFormErrors(['date' => 'required']);

        $team = $this->collection('Team', 'title');
        $zalando = $this->entry($team, 'Zalando');
        $acme = $this->entry($team, 'acme');
        $boho = $this->entry($team, 'BOHO');
        $list = Livewire::test(ListEntries::class, ['parentRecord' => $team])
            ->assertSee('Ordered alphabetically')
            ->assertCanSeeTableRecords([$acme, $boho, $zalando], inOrder: true);
        $this->assertFalse($list->instance()->getTable()->isReorderable());
        $this->assertSame(['acme', 'BOHO', 'Zalando'], $team->publishedEntries()->pluck('title')->all());
    }

    public function test_deleting_a_tag_keeps_its_entries(): void
    {
        $partners = $this->collection('Partners');
        $tag = $partners->tags()->create(['name' => 'Discounts']);
        $entry = $this->entry($partners, 'Acme');
        $entry->tags()->attach($tag);

        Livewire::test(EditCollection::class, ['record' => $partners->id])
            ->fillForm(['tags' => []])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(0, CollectionTag::query()->count());
        $this->assertModelExists($entry);
    }

    public function test_a_page_keeps_its_collection_block_settings(): void
    {
        $partners = $this->collection('Partners');
        $tag = $partners->tags()->create(['name' => 'ESNcard discounts']);
        $page = Page::query()->create(['title' => 'Partners', 'slug' => 'partners', 'content' => [
            ['type' => 'collection', 'data' => ['collection' => $partners->id, 'tags' => [$tag->id], 'template' => 'list', 'per_page' => 24, 'paging' => 'load_more']],
        ]]);

        $block = CollectionBlock::make();
        $this->assertSame('Collection · Partners: all', $block->getLabel(['collection' => $partners->id]));
        $this->assertSame('Collection · Partners: ESNcard discounts', $block->getLabel(['collection' => $partners->id, 'tags' => [(string) $tag->id]]));

        $edit = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $key = array_key_first($edit->get('data.content'));
        $edit->call('save')->assertHasNoFormErrors();

        $data = array_values($page->refresh()->content)[0]['data'];
        $this->assertEquals([$partners->id, [$tag->id], 'list', 24, 'load_more'], [$data['collection'], $data['tags'], $data['template'], $data['per_page'], $data['paging']]);

        $edit->set("data.content.{$key}.data.per_page", 0)
            ->call('save')
            ->assertHasFormErrors(["content.{$key}.data.per_page"]);
    }

    private function collection(string $name, string $orderBy = 'manual'): ContentCollection
    {
        return ContentCollection::query()->create(['name' => $name, 'prefix' => strtolower($name), 'order_by' => $orderBy]);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function entry(ContentCollection $collection, string $title, array $attributes = []): CollectionEntry
    {
        return $collection->entries()->create(['title' => $title, 'status' => PageStatus::Published, ...$attributes]);
    }
}

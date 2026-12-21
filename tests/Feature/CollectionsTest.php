<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Filament\Blocks\CollectionBlock;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PartnerCategory;
use App\Support\Collections\Collections;
use App\Support\Collections\PartnersCollection;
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

    public function test_partner_categories_are_reached_from_the_partners_list_not_the_menu(): void
    {
        $this->get('/admin/partners')->assertOk()->assertSee('href="'.e(url('/admin/partners/categories')).'"', false);
        $this->get('/admin/partners/categories')->assertOk()->assertSee('href="'.e(url('/admin/partners')).'"', false);

        $collections = collect(Filament::getNavigation())->first(fn (NavigationGroup $group): bool => $group->getLabel() === 'Collections');
        $partners = collect($collections?->getItems() ?? [])->first(fn (NavigationItem $item): bool => $item->getLabel() === 'Partners');

        $this->assertNotNull($partners);
        $this->assertSame([], $partners->getChildItems());
        $this->assertTrue($partners->isActive(), 'Partners stays highlighted on the categories page.');
    }

    public function test_the_partners_source_lists_partners_in_order_optionally_by_category(): void
    {
        $esncard = PartnerCategory::query()->create(['name' => 'ESNcard discounts']);
        PartnerCategory::query()->create(['name' => 'Sponsors']);
        Partner::query()->create(['name' => 'Second', 'sort' => 2]);
        $first = Partner::query()->create(['name' => 'First', 'sort' => 1]);
        $first->categories()->attach($esncard);

        $this->assertSame(['First', 'Second'], PartnersCollection::query([])->pluck('name')->all());
        $this->assertSame(['First'], PartnersCollection::query(['categories' => [$esncard->id]])->pluck('name')->all());
        $this->assertSame(PartnersCollection::class, Collections::find('partners'));

        $block = CollectionBlock::make();
        $this->assertSame('Collection · Partners: all', $block->getLabel(['source' => 'partners']));
        $this->assertSame('Collection · Partners: ESNcard discounts', $block->getLabel(['source' => 'partners', 'partners' => ['categories' => [(string) $esncard->id]]]));
    }

    public function test_a_page_keeps_its_collection_block_settings(): void
    {
        $esncard = PartnerCategory::query()->create(['name' => 'ESNcard discounts']);
        $page = Page::query()->create(['title' => 'Partners', 'slug' => 'partners', 'content' => [
            ['type' => 'collection', 'data' => [
                'source' => 'partners',
                'partners' => ['categories' => [$esncard->id], 'layout' => 'logos'],
                'per_page' => 24,
                'paging' => 'load_more',
            ]],
        ]]);

        $edit = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
        $block = array_key_first($edit->get('data.content'));
        $edit->call('save')->assertHasNoFormErrors();

        $data = array_values($page->refresh()->content)[0]['data'];
        $this->assertSame(['partners', 'logos', 24, 'load_more'], [$data['source'], $data['partners']['layout'], (int) $data['per_page'], $data['paging']]);
        $this->assertEquals([$esncard->id], $data['partners']['categories']);

        $edit->set("data.content.{$block}.data.per_page", 0)
            ->call('save')
            ->assertHasFormErrors(["content.{$block}.data.per_page"]);
    }

    public function test_partners_are_listed_under_collections_in_the_admin(): void
    {
        $this->get('/admin')->assertOk()->assertSeeInOrder(['Collections', 'Partners', 'Settings']);
    }
}

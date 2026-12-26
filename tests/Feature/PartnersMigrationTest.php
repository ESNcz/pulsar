<?php

namespace Tests\Feature;

use App\Models\ContentCollection;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Partners of releases up to 0.4.x become a collection (2026_12_22_100001_move_partners_to_a_collection).
 */
class PartnersMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const string MIGRATION = 'migrations/2026_12_22_100001_move_partners_to_a_collection.php';

    private const string DROP_MIGRATION = 'migrations/2026_12_26_100000_drop_the_old_partner_tables.php';

    protected function setUp(): void
    {
        parent::setUp();

        // The old tables as they were before the move; a later migration drops them.
        (require database_path(self::DROP_MIGRATION))->down();
    }

    public function test_partners_keep_their_address_text_links_and_place_on_pages(): void
    {
        $this->withoutVite();
        config(['pulsar.installed' => true]);

        DB::table('partner_categories')->insert([['id' => 7, 'name' => 'Sponsors', 'sort' => 2], ['id' => 9, 'name' => 'Discounts', 'sort' => 1]]);
        DB::table('partners')->insert([
            ['id' => 3, 'name' => 'Kavárna', 'slug' => 'kavarna', 'status' => 'published', 'description' => '<p>10 % <strong>off</strong></p>', 'links' => '[{"label":"Menu","url":"https://kavarna.example"},{"label":"Map","url":"https://map.example"}]', 'sort' => 2],
            ['id' => 5, 'name' => 'Acme', 'slug' => 'acme-2', 'status' => 'draft', 'description' => null, 'links' => null, 'sort' => 1],
        ]);
        DB::table('partner_partner_category')->insert([['partner_id' => 3, 'partner_category_id' => 7], ['partner_id' => 3, 'partner_category_id' => 9]]);
        $old = [
            ['type' => 'rich_text', 'data' => ['body' => '<p>Žluťoučký kůň</p>']],
            ['type' => 'collection', 'data' => ['source' => 'partners', 'partners' => ['categories' => ['7'], 'layout' => 'logos'], 'per_page' => 14, 'paging' => 'load_more']],
        ];
        $page = Page::query()->create(['title' => 'Partners', 'slug' => 'partners', 'status' => 'published', 'content' => $old]);

        $migration = require database_path(self::MIGRATION);
        $migration->up();

        $collection = ContentCollection::query()->sole();
        $this->assertSame(['Partners', 'partners'], [$collection->name, $collection->prefix]);
        $this->assertSame(['Discounts', 'Sponsors'], $collection->tags->pluck('name')->all());
        $this->assertSame(['acme-2', 'kavarna'], $collection->entries()->orderBy('sort')->pluck('slug')->all());

        $buttons = $collection->entries()->where('slug', 'kavarna')->sole()->content[1]['data']['buttons'];
        $this->assertSame(['Menu' => 'solid', 'Map' => 'outline'], array_column($buttons, 'type', 'label'));

        $sponsors = $collection->tags()->where('name', 'Sponsors')->sole();
        $this->assertSame($old[0], $page->refresh()->content[0]);
        $this->assertEquals(
            ['collection' => $collection->id, 'tags' => [$sponsors->id], 'template' => 'logos', 'per_page' => 14, 'paging' => 'load_more'],
            $page->content[1]['data'],
        );

        $this->get('/partners')->assertOk()->assertSee('Kavárna')->assertDontSee('Acme');
        $this->get('/partners/kavarna')->assertOk()->assertSee(['10 % <strong>off</strong>', 'href="https://kavarna.example"', 'Menu', 'Sponsors', 'Discounts'], false);
        $this->get('/partners/acme-2')->assertNotFound();

        $migration->down();

        $this->assertSame(0, ContentCollection::query()->count());
        $this->assertSame(2, DB::table('partners')->count());
        $this->assertEquals(['source' => 'partners', 'partners' => ['categories' => [7], 'layout' => 'logos'], 'per_page' => 14, 'paging' => 'load_more'], $page->refresh()->content[1]['data']);
    }

    public function test_a_site_without_partners_starts_without_collections(): void
    {
        (require database_path(self::MIGRATION))->up();

        $this->assertSame(0, ContentCollection::query()->count());
    }
}

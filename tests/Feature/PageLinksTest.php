<?php

namespace Tests\Feature;

use App\Enums\PageStatus;
use App\Models\CollectionEntry;
use App\Models\ContentCollection;
use App\Models\Page;
use App\Support\Navigation\Homepage;
use App\Support\Pages\PageLinks;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PageLinksTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_has_pages_and_entries_with_their_addresses(): void
    {
        [$home, $about, $entry] = $this->content();

        $this->assertSame([
            'Pages' => ["page:{$about->id}" => 'About us (/about-us) – draft', "page:{$home->id}" => 'Home (/)'],
            'Partners' => ["entry:{$entry->id}" => 'Time Travels (/partners/time-travels)'],
        ], PageLinks::options());

        $this->assertSame(['Pages'], array_keys(PageLinks::options('ABOUT')));
        foreach (['travels', 'partners', '/partners/time'] as $search) {
            $this->assertSame(['Partners'], array_keys(PageLinks::options($search)), $search);
        }
    }

    public function test_other_addresses_can_be_typed(): void
    {
        $this->content();

        foreach ([
            'https://esncard.org/discounts' => 'https://esncard.org/discounts',
            'esncard.org' => 'https://esncard.org',
            'info@esn.example' => 'mailto:info@esn.example',
            '/partners#food' => '/partners#food',
        ] as $typed => $address) {
            $this->assertSame(['Use this address' => [$address => $address]], PageLinks::options($typed));
            $this->assertSame($address, PageLinks::label($address));
        }

        foreach (['javascript:alert(1)', 'https://', 'nothing'] as $typed) {
            $this->assertSame([], PageLinks::options($typed), $typed);
        }
        $this->assertNull(PageLinks::label('javascript:alert(1)'));
        $this->assertNull(PageLinks::label('page:999'));
    }

    public function test_links_follow_a_changed_address_and_leave_out_drafts_and_deleted_pages(): void
    {
        [$home, $about, $entry] = $this->content();
        $entry->update(['slug' => 'timetravels']);
        $links = fn (string ...$links): array => array_map(fn (string $link): array => ['type' => 'image', 'data' => ['link' => $link]], $links);

        $this->assertSame(
            ['/', null, '/partners/timetravels', null, 'https://esncard.org', '/old-path'],
            array_column(array_column(PageLinks::resolve($links("page:{$home->id}", "page:{$about->id}", "entry:{$entry->id}", 'page:999', 'https://esncard.org', '/old-path')), 'data'), 'link'),
        );
        $this->assertSame([['data' => ['title' => 'page:1']]], PageLinks::resolve([['data' => ['title' => 'page:1']]]));
    }

    /**
     * @return array{Page, Page, CollectionEntry}
     */
    private function content(): array
    {
        $home = Page::query()->create(['title' => 'Home', 'slug' => 'home', 'status' => PageStatus::Published]);
        Homepage::current()->set($home);
        $about = Page::query()->create(['title' => 'About us', 'slug' => 'about-us']);
        $partners = ContentCollection::query()->create(['name' => 'Partners', 'prefix' => 'partners']);
        $entry = $partners->entries()->create(['title' => 'Time Travels', 'slug' => 'time-travels', 'status' => PageStatus::Published]);

        return [$home, $about, $entry];
    }
}

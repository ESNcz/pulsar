<?php

namespace Tests\Feature;

use App\Models\MenuLink;
use App\Support\SiteSettings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SiteFrameTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_header_and_footer_come_from_the_navigation_and_the_organisation_data(): void
    {
        $this->withoutVite();
        app(SiteSettings::class)->putGroup('organisation', [
            'type' => 'national',
            'name' => 'ESN Czech Republic',
            'street' => 'Example street 1',
            'postal_code' => '110 00',
            'city' => 'Praha',
            'country' => 'CZ',
            'email' => 'info@example.org',
            'national_name' => 'ESN Czech Republic',
            'national_website' => 'https://esncz.org',
            'instagram' => 'https://instagram.com/esn',
        ]);
        $about = MenuLink::query()->create(['label' => 'About us', 'url' => 'https://example.org/about']);
        MenuLink::query()->create(['label' => 'Our team', 'url' => 'https://example.org/team', 'parent_id' => $about->id]);

        $html = Blade::render('<x-site.layout>Page body</x-site.layout>');

        $this->assertStringContainsString('<title>ESN Czech Republic</title>', $html);
        $this->assertStringContainsString('Our team', $html);
        $this->assertStringContainsString('aria-controls="nav-'.$about->id.'"', $html);
        $this->assertStringContainsString('110 00 Praha', $html);
        $this->assertStringContainsString('Czechia', $html);
        $this->assertStringContainsString('Instagram', $html);
        $this->assertStringNotContainsString('Facebook', $html);
        // A national organisation does not link to itself under "ESN network".
        $this->assertStringNotContainsString('href="https://esncz.org"', $html);
    }

    public function test_a_section_links_its_national_organisation_and_empty_parts_are_left_out(): void
    {
        $this->withoutVite();
        app(SiteSettings::class)->putGroup('organisation', [
            'type' => 'section',
            'name' => 'ESN section',
            'national_name' => 'ESN Czech Republic',
            'national_website' => 'https://esncz.org',
        ]);

        $html = Blade::render('<x-site.layout>Page body</x-site.layout>');

        $this->assertStringContainsString('href="https://esncz.org"', $html);
        $this->assertStringContainsString('ESN International', $html);
        $this->assertStringNotContainsString('Follow us', $html);
        $this->assertStringNotContainsString('data-mobile-nav-toggle', $html);
    }
}

<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class OrganisationDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar');
    }

    public function test_the_national_organisation_shows_its_esn_data(): void
    {
        config(['pulsar.organisation_code' => 'CZ']);

        $this->get('/admin/settings/organisation')
            ->assertOk()
            ->assertSee([
                'ESN Czech Republic', 'National organisation', 'czech_republic@esn.org', 'https://www.esncz.org/',
                'Senovážné náměstí 977/24', 'https://www.instagram.com/esn_cz/', 'CZ/CZ.png',
            ])
            // Only local sections have a university, cities and a map location.
            ->assertDontSee(['University', 'Show on map']);
    }

    public function test_a_local_section_also_shows_its_university_and_location(): void
    {
        $section = collect(json_decode((string) file_get_contents(resource_path('data/sections.json')), true))
            ->first(fn (array $section): bool => ($section['state'] ?? null) === 'active'
                && filled($section['university_name'] ?? null) && filled($section['geolocation']['lat'] ?? null));
        config(['pulsar.organisation_code' => $section['code']]);

        $this->get('/admin/settings/organisation')
            ->assertOk()
            ->assertSee(['Local section', 'University', $section['university_name'], 'Show on map']);
    }

    public function test_an_unknown_code_is_explained(): void
    {
        config(['pulsar.organisation_code' => 'XX-NOPE']);

        $this->get('/admin/settings/organisation')
            ->assertOk()
            ->assertSee(['Organisation not found', 'XX-NOPE']);
    }
}

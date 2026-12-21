<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Filament\Pages\OrganisationDetails;
use App\Support\Organisation;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class OrganisationDetailsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['pulsar.organisation_code' => 'CZ-PRAG-VSCHT']);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar');
    }

    public function test_the_organisation_is_entered_by_hand(): void
    {
        Livewire::test(OrganisationDetails::class)
            ->fillForm([
                'logo' => UploadedFile::fake()->image('logo.png'),
                'name' => 'ESN UCT Prague',
                'type' => Organisation::TYPE_SECTION,
                'street' => 'Technická 5',
                'postal_code' => '16628',
                'city' => 'Praha',
                'country' => 'Czechia',
                'email' => 'it@esnuct.cz',
                'national_name' => 'ESN Czech Republic',
                'national_website' => 'https://www.esncz.org/',
                'instagram' => 'https://www.instagram.com/esnuctprague/',
            ])
            ->call('save')
            ->assertHasNoFormErrors()
            ->assertNotified('Saved');

        $organisation = app(Organisation::class);
        $this->assertSame('ESN UCT Prague', $organisation->name());
        $this->assertSame('Technická 5', $organisation->get('street'));
        $this->assertSame('https://www.esncz.org/', $organisation->get('national_website'));
        $this->assertNotNull($organisation->logoUrl());
        Storage::disk('public')->assertExists((string) $organisation->get('logo'));

        $this->get('/admin/settings/organisation')->assertOk()->assertSee(['CZ-PRAG-VSCHT', 'Not fetched from ESN Accounts yet']);
        // The header Save button must point at the form, or clicking it submits nothing.
        $this->get('/admin/settings/organisation')->assertSee('form="form"', false);
    }

    public function test_links_must_be_web_addresses_and_the_name_is_required(): void
    {
        Livewire::test(OrganisationDetails::class)
            ->fillForm(['name' => '', 'facebook' => 'javascript:alert(1)'])
            ->call('save')
            ->assertHasFormErrors(['name' => 'required', 'facebook']);
    }

    public function test_sites_installed_before_the_data_was_stored_read_the_esn_list(): void
    {
        config(['pulsar.organisation_code' => 'CZ']);

        $this->get('/admin/settings/organisation')
            ->assertOk()
            ->assertSee(['ESN Czech Republic', 'czech_republic@esn.org'])
            // The logo is never hotlinked from ESN Accounts.
            ->assertDontSee('esn_accounts_groups');

        $this->assertSame('Senovážné náměstí 977/24', app(Organisation::class)->get('street'));
        $this->assertSame('https://www.instagram.com/esn_cz/', app(Organisation::class)->get('instagram'));
    }
}

<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Filament\Pages\OrganisationDetails;
use App\Models\Activity;
use App\Support\Esn\EsnData;
use App\Support\Organisation;
use App\Support\SiteSettings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * ESN Accounts is always faked here: the tests never call accounts.esn.org.
 */
class EsnDataTest extends TestCase
{
    use RefreshDatabase;

    private const string LOGO = 'https://accounts.esn.org/modules/custom/esn_accounts_groups/images/logos/CZ/CZ.png';

    /** What the fake ESN Accounts answers; tests change it between fetches. */
    private string $email = 'czech_republic@esn.org';

    private string $logo = 'logo';

    private string $logoType = 'image/png';

    private bool $czechListed = true;

    protected function setUp(): void
    {
        parent::setUp();

        config(['pulsar.organisation_code' => 'CZ']);
        $this->fakeEsnAccounts();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar');
    }

    public function test_fetching_replaces_the_data_and_logo_and_says_what_changed(): void
    {
        // Entered by hand first.
        app(SiteSettings::class)->putGroup('organisation', [
            ...EsnData::current()->detailsFor('CZ'),
            'email' => 'typed@esncz.org',
        ]);
        $this->email = 'new@esncz.org';

        Livewire::test(OrganisationDetails::class)
            ->callAction('fetch')
            ->assertNotified('Updated from ESN Accounts')
            ->assertSchemaStateSet(['email' => 'new@esncz.org']);

        $organisation = app(Organisation::class);
        $this->assertSame('new@esncz.org', $organisation->get('email'));
        $this->assertSame('/storage/organisation/', substr((string) parse_url((string) $organisation->logoUrl(), PHP_URL_PATH), 0, 22));
        $this->assertSame(['email', 'logo'], Activity::query()->where('event', 'esn_fetch')->sole()->properties['changes']);
        $this->assertNotNull(app(SiteSettings::class)->get('organisation.fetched_at'));

        // Nothing new: nothing changes, the logo file stays.
        $logo = $organisation->get('logo');
        $this->assertSame([], EsnData::current()->refresh('CZ'));
        $this->assertSame($logo, $this->storedLogo());

        // A new logo image replaces the old file.
        $this->logo = 'logo-v2';
        $this->assertSame(['logo'], EsnData::current()->refresh('CZ'));
        $this->assertNotSame($logo, $this->storedLogo());
        Storage::disk('public')->assertMissing((string) $logo);
    }

    public function test_the_setup_imports_the_chosen_organisation_and_survives_a_blocked_logo(): void
    {
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['accounts.esn.org/*' => Http::response('<title>Just a moment...</title>', 403)]);

        $warnings = EsnData::current()->import('CZ');

        $this->assertStringContainsString('Cloudflare challenge', $warnings[0]);
        $this->assertSame('ESN Czech Republic', app(Organisation::class)->name());
        $this->assertNull(app(Organisation::class)->logoUrl());
        $this->assertNull(app(SiteSettings::class)->get('organisation.fetched_at'), 'the bundled list is not a fetch');

        $section = EsnData::current()->detailsFor('AT-WIEN-UAS');
        $this->assertSame(['Wohlmutstraße 22', '1020', 'Vienna', 'ESN Austria'], [$section['street'], $section['postal_code'], $section['city'], $section['national_name']]);
    }

    public function test_a_blocked_or_broken_esn_accounts_changes_nothing(): void
    {
        // A fresh fake factory: the default fake above would answer first.
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake(['accounts.esn.org/*' => Http::response('<title>Just a moment...</title>', 403)]);

        Livewire::test(OrganisationDetails::class)
            ->callAction('fetch')
            ->assertNotified('Could not fetch from ESN Accounts');

        $this->assertFalse(EsnData::current()->hasLists());
        $this->assertNull(app(SiteSettings::class)->get('organisation.email'));
    }

    public function test_an_organisation_no_longer_listed_keeps_its_data(): void
    {
        EsnData::current()->refresh('CZ');
        $this->czechListed = false;

        Livewire::test(OrganisationDetails::class)
            ->callAction('fetch')
            ->assertNotified('Organisation not found');

        $this->assertSame('czech_republic@esn.org', app(SiteSettings::class)->get('organisation.email'));
    }

    public function test_only_raster_logos_are_stored(): void
    {
        $this->logo = '<svg onload="alert(1)"/>';
        $this->logoType = 'image/svg+xml';

        $this->expectExceptionMessage('not a PNG, JPEG, WebP or GIF');
        EsnData::current()->refresh('CZ');
    }

    /**
     * ESN Accounts answering with the bundled lists, ESN Czech Republic's email and logo from the properties above.
     */
    private function fakeEsnAccounts(): void
    {
        $bundled = fn (string $file): array => json_decode((string) file_get_contents(resource_path("data/{$file}")), true);

        Http::fake([
            'accounts.esn.org/api/v2/countries' => fn () => Http::response(collect($bundled('countries.json'))
                ->filter(fn (array $country): bool => $this->czechListed || $country['code'] !== 'CZ')
                ->map(fn (array $country): array => $country['code'] === 'CZ' ? [...$country, 'email' => $this->email, 'logo' => self::LOGO] : $country)
                ->values()->all()),
            'accounts.esn.org/api/v2/sections' => fn () => Http::response($bundled('sections.json')),
            self::LOGO => fn () => Http::response($this->logo, 200, ['Content-Type' => $this->logoType]),
        ]);
    }

    private function storedLogo(): ?string
    {
        app()->forgetInstance(SiteSettings::class);

        return app(SiteSettings::class)->get('organisation.logo');
    }
}

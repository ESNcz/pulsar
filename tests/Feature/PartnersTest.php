<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Filament\Resources\PartnerCategories\Pages\ManagePartnerCategories;
use App\Filament\Resources\Partners\Pages\CreatePartner;
use App\Filament\Resources\Partners\Pages\EditPartner;
use App\Filament\Resources\Partners\Pages\ListPartners;
use App\Models\Media;
use App\Models\Partner;
use App\Models\PartnerCategory;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class PartnersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar');
    }

    public function test_admin_partner_pages_render(): void
    {
        $category = PartnerCategory::query()->create(['name' => 'Main partners']);
        $partner = Partner::query()->create(['name' => 'Acme']);
        $partner->categories()->attach($category);

        $this->get('/admin/partners')->assertOk()->assertSee(['Acme', 'Main partners']);
        $this->get('/admin/partners/create')->assertOk()->assertSee('A partner can be in several categories.');
        $this->get("/admin/partners/{$partner->id}/edit")->assertOk();
        $this->get('/admin/partners/categories')->assertOk()->assertSee('Main partners');
    }

    public function test_a_partner_is_created_with_categories_and_links(): void
    {
        $discounts = PartnerCategory::query()->create(['name' => 'Discounts']);
        $main = PartnerCategory::query()->create(['name' => 'Main partners']);

        Livewire::test(CreatePartner::class)
            ->fillForm([
                'name' => 'Acme',
                'categories' => [$discounts->id, $main->id],
                'description' => '<p>10 % off with the ESNcard</p>',
                'links' => [['label' => 'Website', 'url' => 'https://acme.example']],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $partner = Partner::query()->sole();
        $this->assertEqualsCanonicalizing(['Discounts', 'Main partners'], $partner->categories->pluck('name')->all());
        $this->assertSame([['label' => 'Website', 'url' => 'https://acme.example']], $partner->links);
        $this->assertStringContainsString('ESNcard', (string) $partner->description);
    }

    public function test_a_logo_can_be_replaced_or_removed(): void
    {
        Storage::fake('public');
        $old = $this->media('old-logo');
        $new = $this->media('new-logo');
        $partner = Partner::query()->create(['name' => 'Acme', 'logo_id' => $old->id]);

        $this->get("/admin/partners/{$partner->id}/edit")->assertOk()->assertSee(['Logo options', 'Replace', 'Remove']);
        $this->get('/admin/partners/create')->assertOk()->assertDontSee('Replace')->assertSee('Add media');

        Livewire::test(EditPartner::class, ['record' => $partner->id])
            ->assertActionVisible(TestAction::make('removeLogo')->schemaComponent('logo'))
            ->assertSeeHtml('$wire.mountAction(\'launchPanel\', {}, { schemaComponent: \'form.logo.logo_id\' })')
            ->mountAction(TestAction::make('launchPanel')->schemaComponent('logo.logo_id'))
            ->assertActionMounted(TestAction::make('launchPanel')->schemaComponent('logo.logo_id'));

        Livewire::test(EditPartner::class, ['record' => $partner->id])
            ->call('callSchemaComponentMethod', 'form.logo.logo_id', 'updateState', [[
                'statePath' => 'data.logo_id',
                'media' => [['id' => $new->id]],
            ]])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($new->id, $partner->fresh()?->logo_id);

        Livewire::test(EditPartner::class, ['record' => $partner->id])
            ->callAction(TestAction::make('removeLogo')->schemaComponent('logo'))
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertNull($partner->fresh()?->logo_id);
        $this->assertModelExists($new);
    }

    public function test_links_need_a_label_and_a_valid_url(): void
    {
        Livewire::test(CreatePartner::class)
            ->fillForm([
                'name' => 'Acme',
                'links' => [['label' => '', 'url' => 'not a url']],
            ])
            ->call('create')
            ->assertHasFormErrors(['links.0.label' => 'required', 'links.0.url' => 'url']);

        $this->assertSame(0, Partner::query()->count());
    }

    public function test_new_partners_go_to_the_end_and_can_be_reordered(): void
    {
        $first = Partner::query()->create(['name' => 'First']);
        $second = Partner::query()->create(['name' => 'Second']);

        $this->assertLessThan($second->sort, $first->sort);

        Livewire::test(ListPartners::class)
            ->call('reorderTable', [(string) $second->id, (string) $first->id])
            ->assertCanSeeTableRecords([$second, $first], inOrder: true);
    }

    public function test_deleting_a_category_keeps_its_partners(): void
    {
        $category = PartnerCategory::query()->create(['name' => 'Discounts']);
        $partner = Partner::query()->create(['name' => 'Acme']);
        $partner->categories()->attach($category);

        Livewire::test(ManagePartnerCategories::class)
            ->callAction(TestAction::make(DeleteAction::class)->table($category));

        $this->assertModelMissing($category);
        $this->assertModelExists($partner);
        $this->assertSame(0, $partner->categories()->count());
    }

    private function media(string $name): Media
    {
        return Media::query()->create([
            'disk' => 'public',
            'visibility' => 'public',
            'name' => $name,
            'path' => UploadedFile::fake()->image("{$name}.webp", 100, 100)->store('', 'public'),
            'width' => 100,
            'height' => 100,
            'size' => 100,
            'type' => 'image/webp',
            'ext' => 'webp',
        ]);
    }
}

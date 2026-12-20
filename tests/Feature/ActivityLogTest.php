<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Filament\Auth\Login;
use App\Filament\Resources\ActivityLog\Pages\ListActivities;
use App\Models\Activity;
use App\Models\Page;
use App\Models\Partner;
use App\Models\PartnerCategory;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityLogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['pulsar.admin.username' => 'admin', 'pulsar.admin.password_hash' => Hash::make('correct-horse-battery')]);
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar');
    }

    public function test_changes_are_logged_with_the_admin_and_the_changed_fields(): void
    {
        $page = Page::create(['title' => 'About us', 'slug' => 'about', 'content' => []]);
        $page->update(['title' => 'About ESN', 'content' => [['type' => 'text', 'data' => ['text' => str_repeat('Long text. ', 100)]]]]);

        $updated = Activity::query()->where('event', 'updated')->sole();

        $this->assertSame('admin', $updated->by());
        $this->assertSame('About ESN', $updated->subjectName());
        $this->assertSame('About us', $updated->attribute_changes['old']['title']);
        $this->assertSame('About ESN', $updated->attribute_changes['attributes']['title']);
        // Long values are not copied into the log.
        $this->assertMatchesRegularExpression('/^\[[\d,]+ characters\]$/', $updated->attribute_changes['attributes']['content']);
        $this->assertArrayNotHasKey('updated_at', $updated->attribute_changes['attributes']);
    }

    public function test_reordering_alone_is_not_logged_and_deleted_items_keep_their_name(): void
    {
        $partner = Partner::create(['name' => 'Kavárna']);
        PartnerCategory::create(['name' => 'Gastro']);
        $partner->update(['sort' => 5]);
        $partner->delete();

        $this->assertSame(['created', 'created', 'deleted'], Activity::query()->orderBy('id')->pluck('event')->all());
        $this->assertSame('Kavárna', Activity::query()->where('event', 'deleted')->sole()->subjectName());
    }

    public function test_sign_ins_are_logged_but_never_the_password(): void
    {
        Auth::guard('pulsar')->logout();
        $this->assertSame('Signed out', Activity::query()->sole()->description);
        Activity::query()->delete();

        Livewire::test(Login::class)
            ->fillForm(['username' => 'admin', 'password' => 'wrong-password'])
            ->call('authenticate');
        Livewire::test(Login::class)
            ->fillForm(['username' => 'admin', 'password' => 'correct-horse-battery'])
            ->call('authenticate');

        $this->assertSame(['login_failed', 'login'], Activity::query()->orderBy('id')->pluck('event')->all());
        $this->assertSame('admin', Activity::query()->where('event', 'login')->sole()->by());
        $this->assertStringNotContainsString('wrong-password', Activity::query()->get()->toJson());
    }

    public function test_the_log_lists_entries_and_shows_the_changes(): void
    {
        $category = PartnerCategory::create(['name' => 'Gastro']);
        $category->update(['name' => 'Food & drinks']);
        $updated = Activity::query()->where('event', 'updated')->sole();

        $this->get('/admin/settings/activity-log')
            ->assertOk()
            ->assertSee(['Partner category: Food &amp; drinks', 'Changed: name', 'admin'], escape: false);

        Livewire::test(ListActivities::class)
            ->mountAction(TestAction::make('view')->table($updated))
            ->assertMountedActionModalSee(['Before', 'Gastro', 'Food & drinks']);
    }
}

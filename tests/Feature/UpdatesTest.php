<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Filament\Pages\Updates;
use App\Models\Activity;
use App\Support\SiteLayout;
use App\Updates\Release;
use App\Updates\UpdateFailed;
use App\Updates\UpdateLog;
use App\Updates\Updater;
use App\Updates\UpdateStore;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class UpdatesTest extends TestCase
{
    use RefreshDatabase;

    private const DOWNLOAD = 'https://github.com/ESNcz/pulsar/releases/download/v9.0.0/pulsar-v9.0.0.zip';

    private string $temp;

    protected function setUp(): void
    {
        parent::setUp();

        $this->temp = sys_get_temp_dir().'/pulsar-updates-'.bin2hex(random_bytes(4));
        File::ensureDirectoryExists($this->temp.'/storage');
        $this->app->useStoragePath($this->temp.'/storage');

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->temp);

        parent::tearDown();
    }

    public function test_the_daily_check_finds_a_newer_release_and_the_page_shows_it(): void
    {
        $this->fakeGitHub();

        $this->artisan('pulsar:update-check')
            ->expectsOutputToContain('Pulsar 9.0.0 is available')
            ->assertSuccessful();

        $this->assertSame('9.0.0', UpdateStore::current()->latestRelease()?->version);

        $this->get('/admin/settings/updates')
            ->assertOk()
            ->assertSee(['9.0.0', 'Faster media library', 'The scheduler is not running', 'This site cannot be updated from here']);
    }

    public function test_a_release_without_its_package_is_not_offered(): void
    {
        Http::fake(['api.github.com/*' => Http::response($this->githubRelease(assets: []))]);

        $this->artisan('pulsar:update-check')
            ->expectsOutputToContain('has no release package yet')
            ->assertFailed();

        $this->assertNull(UpdateStore::current()->latestRelease());
        $this->assertStringContainsString('no release package', (string) UpdateStore::current()->lastCheck()['error']);
    }

    public function test_the_admin_approves_an_update_for_the_scheduler_and_can_cancel_it(): void
    {
        $this->fakeGitHub();
        $this->useReleaseLayout();
        $this->artisan('pulsar:update-check');

        Livewire::test(Updates::class)
            ->assertActionVisible('update')
            ->callAction('update')
            ->assertNotified('Update to 9.0.0 approved');

        $this->assertSame('9.0.0', UpdateStore::current()->request()['version'] ?? null);

        Livewire::test(Updates::class)
            ->assertActionHidden('update')
            ->callAction('cancelUpdate');

        $this->assertNull(UpdateStore::current()->request());
    }

    public function test_the_page_reloads_itself_when_an_approved_update_moves_on(): void
    {
        $store = UpdateStore::current();
        $store->approve('9.0.0');
        $approved = $this->getJson('/admin/settings/updates/progress')->assertOk()->json('progress');

        $this->get('/admin/settings/updates')
            ->assertOk()
            ->assertSee('/admin/settings/updates/progress')
            ->assertSee($approved);

        $store->clearRequest();
        $store->saveStatus(['state' => 'running', 'step' => 'Backing up the database', 'to' => '9.0.0']);
        $running = $this->getJson('/admin/settings/updates/progress')->json('progress');
        $this->assertNotSame($approved, $running);

        $store->saveStatus(['state' => 'running', 'step' => 'Switching to the new release', 'to' => '9.0.0']);
        $this->assertNotSame($running, $this->getJson('/admin/settings/updates/progress')->json('progress'));

        Auth::guard('pulsar')->logout();
        $this->get('/admin/settings/updates/progress')->assertRedirect();
    }

    public function test_the_scheduler_does_nothing_without_an_approved_update(): void
    {
        Http::fake();

        $this->artisan('pulsar:update', ['--approved' => true])->assertSuccessful();

        Http::assertNothingSent();
        $this->assertSame([], UpdateStore::current()->history());
    }

    public function test_an_approval_for_an_outdated_version_is_not_run(): void
    {
        $this->fakeGitHub();
        UpdateStore::current()->approve('8.0.0');

        $this->artisan('pulsar:update', ['--approved' => true])->assertFailed();

        $run = UpdateStore::current()->history()[0];
        $this->assertSame('failed', $run['state']);
        $this->assertStringContainsString('no longer the latest (9.0.0)', $run['message']);
        $this->assertNull(UpdateStore::current()->request());
        $this->assertSame('Update failed: 0.0.0 → 8.0.0', Activity::query()->where('event', 'update')->sole()->description);

        $this->get('/admin/settings/updates')
            ->assertOk()
            ->assertSee(['0.0.0 → 8.0.0 · Failed', 'no longer the latest']);
    }

    public function test_a_package_with_a_wrong_checksum_changes_nothing(): void
    {
        $this->fakeGitHub(checksum: str_repeat('0', 64));
        $layout = $this->useReleaseLayout();
        $release = Release::fromGitHub($this->githubRelease());
        $log = new UpdateLog('0.0.0', '9.0.0');

        try {
            app(Updater::class)->update($release, $log);
            $this->fail('The update should have failed.');
        } catch (UpdateFailed $exception) {
            $this->assertFalse($exception->rolledBack);
            $this->assertStringContainsString('Checksum mismatch', $exception->getMessage());
        }

        $this->assertDirectoryDoesNotExist($layout->releasePath('9.0.0'));
        $this->assertSame(realpath($layout->basePath()), $layout->currentRelease());
        $this->assertStringContainsString('Nothing on the site was changed.', (string) file_get_contents((string) UpdateLog::find($log->name())));
        $this->assertCount(1, File::glob(storage_path('app/private/backups/*.jsonl.gz')));
    }

    /**
     * A site folder in the release layout, with `current` pointing at a fake installed release.
     */
    private function useReleaseLayout(): SiteLayout
    {
        $site = $this->temp.'/site';
        File::ensureDirectoryExists($site.'/releases/0.0.0');
        symlink('releases/0.0.0', $site.'/current');

        $layout = new SiteLayout($site.'/releases/0.0.0');
        $this->app->instance(SiteLayout::class, $layout);

        return $layout;
    }

    private function fakeGitHub(?string $checksum = null): void
    {
        $package = 'zip contents';

        Http::fake([
            'api.github.com/repos/ESNcz/pulsar/releases/latest' => Http::response($this->githubRelease()),
            self::DOWNLOAD.'.sha256' => Http::response(($checksum ?? hash('sha256', $package)).'  pulsar-v9.0.0.zip'),
            self::DOWNLOAD => Http::response($package),
        ]);
    }

    /**
     * @param  list<string>|null  $assets
     * @return array<string, mixed>
     */
    private function githubRelease(?array $assets = null): array
    {
        return [
            'tag_name' => 'v9.0.0',
            'body' => '## Changes'.PHP_EOL.'- Faster media library',
            'published_at' => '2026-12-20T10:00:00Z',
            'html_url' => 'https://github.com/ESNcz/pulsar/releases/tag/v9.0.0',
            'assets' => array_map(
                fn (string $name): array => ['name' => $name, 'browser_download_url' => dirname(self::DOWNLOAD).'/'.$name],
                $assets ?? ['pulsar-v9.0.0.zip', 'pulsar-v9.0.0.zip.sha256'],
            ),
        ];
    }
}

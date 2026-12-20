<?php

namespace Tests\Feature;

use App\Updates\RetiredRelease;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class RetiredReleaseTest extends TestCase
{
    private string $site;

    protected function setUp(): void
    {
        parent::setUp();

        $this->site = storage_path('framework/testing/retired-'.getmypid());
        File::deleteDirectory($this->site);
        File::ensureDirectoryExists($this->site.'/releases/0.3.1/public');
        File::put($this->site.'/releases/0.3.1/artisan', '');
        File::put($this->site.'/releases/0.3.1/public/index.php', '<?php echo "served by 0.3.1";');
        symlink('releases/0.3.1', $this->site.'/current');
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->site);

        parent::tearDown();
    }

    public function test_a_removed_release_forwards_stale_requests_to_the_current_one(): void
    {
        File::ensureDirectoryExists($this->site.'/releases/0.2.1/vendor');
        File::put($this->site.'/releases/0.2.1/artisan', '');

        RetiredRelease::retire($this->site.'/releases/0.2.1');

        $this->assertSame(['index.php'], array_map(basename(...), File::allFiles($this->site.'/releases/0.2.1')));
        $this->assertTrue(RetiredRelease::isRetired($this->site.'/releases/0.2.1'));
        $this->assertFalse(RetiredRelease::isRetired($this->site.'/releases/0.3.1'));

        $result = Process::run([PHP_BINARY, $this->site.'/releases/0.2.1/public/index.php']);
        $this->assertSame('served by 0.3.1', $result->output());
    }

    public function test_releases_an_older_updater_deleted_get_their_stub_back_and_old_stubs_expire(): void
    {
        $logs = $this->site.'/logs';
        File::ensureDirectoryExists($logs);
        File::put($logs.'/2026-12-20-233203-0.3.0-to-0.3.1.log', '');
        File::put($logs.'/2026-12-20-125930-0.2.1-to-0.2.3.log', '');
        File::put($logs.'/2026-10-01-100000-0.1.0-to-0.2.0.log', '');
        touch($logs.'/2026-10-01-100000-0.1.0-to-0.2.0.log', time() - 40 * 86400);

        $restored = RetiredRelease::restoreMissing($this->site.'/releases', $logs);

        // 0.3.0 and 0.2.1 were live and are gone; 0.1.0 is too old to matter; the versions updated to are never touched.
        $this->assertEqualsCanonicalizing(['0.3.0', '0.2.1'], array_map(basename(...), $restored));
        $this->assertFileExists($this->site.'/releases/0.2.1/public/index.php');
        $this->assertDirectoryDoesNotExist($this->site.'/releases/0.2.3');

        touch($this->site.'/releases/0.2.1', time() - 31 * 86400);
        $this->assertSame([$this->site.'/releases/0.2.1'], RetiredRelease::pruneStubs($this->site.'/releases'));
        $this->assertDirectoryExists($this->site.'/releases/0.3.1', 'full releases are never pruned');
    }
}

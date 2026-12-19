<?php

namespace Tests\Unit;

use App\Support\ReleaseInfo;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class ReleaseInfoTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dir = sys_get_temp_dir().'/pulsar-release-'.uniqid();
        File::ensureDirectoryExists($this->dir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);

        parent::tearDown();
    }

    public function test_missing_files_give_null(): void
    {
        $release = new ReleaseInfo($this->dir.'/version.txt', $this->dir.'/last-update');

        $this->assertNull($release->version());
        $this->assertNull($release->lastUpdate());
    }

    public function test_it_reads_the_version_and_records_the_last_update(): void
    {
        File::put($this->dir.'/version.txt', "1.2.3\n");
        $release = new ReleaseInfo($this->dir.'/version.txt', $this->dir.'/state/last-update');

        $release->markUpdated(CarbonImmutable::parse('2026-12-19T10:00:00+00:00'));

        $this->assertSame('1.2.3', $release->version());
        $this->assertSame('2026-12-19T10:00:00+00:00', $release->lastUpdate()?->toIso8601String());
    }
}

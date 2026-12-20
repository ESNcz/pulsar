<?php

namespace Tests\Feature;

use App\Models\Partner;
use App\Models\PartnerCategory;
use App\Updates\DatabaseBackup;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class DatabaseBackupTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_backup_restores_rows_relations_and_unicode(): void
    {
        $category = PartnerCategory::create(['name' => 'Gastro']);
        $partner = Partner::create([
            'name' => 'Kavárna Žluťoučký kůň',
            'description' => '<p>10 % sleva</p>',
            'links' => [['label' => 'Web', 'url' => 'https://example.org/']],
        ]);
        $partner->categories()->attach($category);

        $path = sys_get_temp_dir().'/pulsar-backup-'.bin2hex(random_bytes(4)).'.jsonl.gz';
        $saved = (new DatabaseBackup)->dump($path, '0.1.0');

        // What a failed update could leave behind.
        $partner->categories()->detach();
        Partner::query()->delete();
        PartnerCategory::create(['name' => 'Added after the backup']);
        $migrations = DB::table('migrations')->count();

        $restored = (new DatabaseBackup)->restore($path);
        File::delete($path);

        $this->assertSame($saved, $restored);
        $this->assertSame(['Gastro'], PartnerCategory::pluck('name')->all());
        $restoredPartner = Partner::sole();
        $this->assertSame($partner->id, $restoredPartner->id);
        $this->assertSame('Kavárna Žluťoučký kůň', $restoredPartner->name);
        $this->assertSame([['label' => 'Web', 'url' => 'https://example.org/']], $restoredPartner->links);
        $this->assertSame(['Gastro'], $restoredPartner->categories->pluck('name')->all());
        $this->assertSame($migrations, DB::table('migrations')->count());
    }

    public function test_a_file_that_is_not_a_backup_is_refused(): void
    {
        $path = sys_get_temp_dir().'/pulsar-not-a-backup-'.bin2hex(random_bytes(4)).'.jsonl.gz';
        file_put_contents($path, gzencode('{"hello":"world"}'.PHP_EOL));

        try {
            $this->expectExceptionMessage('is not a Pulsar backup');
            (new DatabaseBackup)->restore($path);
        } finally {
            File::delete($path);
        }
    }
}

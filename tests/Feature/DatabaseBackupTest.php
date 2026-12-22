<?php

namespace Tests\Feature;

use App\Models\CollectionEntry;
use App\Models\CollectionTag;
use App\Models\ContentCollection;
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
        $collection = ContentCollection::create(['name' => 'Partners', 'prefix' => 'partners']);
        $tag = $collection->tags()->create(['name' => 'Gastro']);
        $content = [['type' => 'rich_text', 'data' => ['body' => '<p>10 % sleva</p>']]];
        $entry = $collection->entries()->create(['title' => 'Kavárna Žluťoučký kůň', 'content' => $content]);
        $entry->tags()->attach($tag);

        $path = sys_get_temp_dir().'/pulsar-backup-'.bin2hex(random_bytes(4)).'.jsonl.gz';
        $saved = (new DatabaseBackup)->dump($path, '0.1.0');

        // What a failed update could leave behind.
        $entry->tags()->detach();
        CollectionEntry::query()->delete();
        $collection->tags()->create(['name' => 'Added after the backup']);
        $migrations = DB::table('migrations')->count();

        $restored = (new DatabaseBackup)->restore($path);
        File::delete($path);

        $this->assertSame($saved, $restored);
        $this->assertSame(['Gastro'], CollectionTag::pluck('name')->all());
        $restored = CollectionEntry::sole();
        $this->assertSame($entry->id, $restored->id);
        $this->assertSame('Kavárna Žluťoučký kůň', $restored->title);
        $this->assertSame($content, $restored->content);
        $this->assertSame(['Gastro'], $restored->tags->pluck('name')->all());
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

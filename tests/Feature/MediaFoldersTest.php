<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Livewire\CuratorPanel;
use App\Models\Media;
use App\Models\MediaFolder;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\TestCase;

class MediaFoldersTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar');
    }

    public function test_the_folder_is_chosen_on_upload(): void
    {
        $this->folder('Welcome week');

        Livewire::test(CreateMedia::class)
            ->fillForm([
                'file' => UploadedFile::fake()->image('welcome.jpg', 800, 600),
                'folder' => 'Welcome week',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertSame('Welcome week', Media::query()->sole()->folder);
    }

    public function test_home_shows_folder_cards_and_loose_files_and_a_folder_shows_its_files(): void
    {
        $events = $this->folder('Events');
        $this->folder('Empty');
        $party = $this->media('party', 'Events');
        $loose = $this->media('misc', null);

        Livewire::test(ListMedia::class)
            ->assertSee(['Folders (2)', 'Events', '1 file', 'Empty', '0 files'])
            ->assertCanSeeTableRecords([$loose])
            ->assertCanNotSeeTableRecords([$party])
            ->set('tableSearch', 'party')
            ->assertCanSeeTableRecords([$party])
            ->assertDontSee('Folders (2)');

        Livewire::withQueryParams(['folder' => $events->id])
            ->test(ListMedia::class)
            ->assertSee('Events')
            ->assertDontSee('Folders (2)')
            ->assertCanSeeTableRecords([$party])
            ->assertCanNotSeeTableRecords([$loose]);
    }

    public function test_folders_can_be_created_renamed_and_deleted(): void
    {
        $page = Livewire::test(ListMedia::class)
            ->callAction('newFolder', data: ['name' => ' Team '])
            ->assertHasNoActionErrors();

        $folder = MediaFolder::query()->sole();
        $this->assertSame('Team', $folder->name);

        $page->callAction('newFolder', data: ['name' => 'Team'])
            ->assertHasActionErrors(['name' => 'unique']);

        $photo = $this->media('board', 'Team');

        $page = Livewire::test(ListMedia::class)
            ->callAction('renameFolder', data: ['name' => 'Board'], arguments: ['folder' => $folder->id])
            ->assertHasNoActionErrors();

        $this->assertSame('Board', $folder->fresh()?->name);
        $this->assertSame('Board', $photo->fresh()?->folder);

        $page->callAction('deleteFolder', data: ['files' => 'keep'], arguments: ['folder' => $folder->id]);

        $this->assertSame(0, MediaFolder::query()->count());
        $this->assertNull($photo->fresh()?->folder);
    }

    public function test_a_folder_can_be_deleted_with_its_files(): void
    {
        $folder = $this->folder('Old');
        $photo = $this->media('old-photo', 'Old');
        $kept = $this->media('misc', null);

        Livewire::test(ListMedia::class)
            ->callAction('deleteFolder', data: ['files' => 'delete'], arguments: ['folder' => $folder->id])
            ->assertHasNoActionErrors();

        $this->assertNull($folder->fresh());
        $this->assertNull($photo->fresh());
        Storage::disk('public')->assertMissing($photo->path);
        $this->assertNotNull($kept->fresh());
    }

    public function test_files_can_be_dropped_onto_a_folder_and_back(): void
    {
        $folder = $this->folder('Events');
        $items = [$this->media('a', null), $this->media('b', null)];
        $ids = array_map(fn (Media $media): string => (string) $media->id, $items);

        Livewire::test(ListMedia::class)->call('moveToFolder', $ids, $folder->id);
        $this->assertSame(['Events', 'Events'], Media::query()->pluck('folder')->all());

        Livewire::test(ListMedia::class)->call('moveToFolder', $ids, null);
        $this->assertSame([null, null], Media::query()->pluck('folder')->all());
    }

    public function test_items_can_be_moved_to_a_folder_in_bulk(): void
    {
        $this->folder('Partners');
        $items = [$this->media('a', null), $this->media('b', null)];

        Livewire::test(ListMedia::class)
            ->callTableBulkAction('moveToFolder', $items, data: ['folder' => 'Partners'])
            ->assertHasNoTableBulkActionErrors();

        $this->assertSame(['Partners', 'Partners'], Media::query()->orderBy('id')->pluck('folder')->all());

        Livewire::withQueryParams(['folder' => MediaFolder::query()->value('id')])
            ->test(ListMedia::class)
            ->callTableBulkAction('moveToFolder', $items, data: ['folder' => null]);

        $this->assertSame([null, null], Media::query()->pluck('folder')->all());
    }

    public function test_the_picker_search_matches_folder_names(): void
    {
        $this->media('bank-logo', 'Partners');
        $this->media('party', 'Events');

        $files = Livewire::test(CuratorPanel::class)
            ->set('search', 'partners')
            ->get('files');

        $this->assertSame(['bank-logo'], array_column($files, 'name'));
    }

    private function folder(string $name): MediaFolder
    {
        return MediaFolder::query()->create(['name' => $name]);
    }

    private function media(string $name, ?string $folder): Media
    {
        $path = UploadedFile::fake()->image("{$name}.webp", 100, 100)->store('', 'public');

        return Media::create([
            'disk' => 'public',
            'directory' => null,
            'visibility' => 'public',
            'name' => $name,
            'path' => $path,
            'width' => 100,
            'height' => 100,
            'size' => 100,
            'type' => 'image/webp',
            'ext' => 'webp',
            'folder' => $folder,
        ]);
    }
}

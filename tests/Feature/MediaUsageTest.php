<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Livewire\CuratorPanel;
use App\Models\ContentCollection;
use App\Models\Media;
use App\Models\MediaFolder;
use App\Models\Page;
use App\Support\MediaUsage;
use App\Support\SiteSettings;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class MediaUsageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar');
    }

    public function test_it_finds_every_place_a_file_is_used_in(): void
    {
        $photo = $this->media('old photo');
        $photo->update(['curations' => [['curation' => ['path' => 'media/old photo/square.webp', 'disk' => 'public']]]]);
        $other = $this->media('other');
        $partners = ContentCollection::query()->create(['name' => 'Partners', 'prefix' => 'partners']);
        $partners->entries()->create(['title' => 'Logo', 'image_id' => $photo->id]);
        $partners->entries()->create(['title' => 'Unrelated', 'image_id' => $other->id]);
        $this->page('A image', [['type' => 'image', 'data' => ['image_id' => $photo->id]]]);
        $this->page('B beside text', [['type' => 'text_image', 'data' => ['body' => '', 'image_id' => (string) $photo->id]]]);
        $this->page('C rich text', [['type' => 'rich_text', 'data' => ['body' => '<img src="/storage/media/old%20photo.webp">']]]);
        $this->page('D crop', [['type' => 'rich_text', 'data' => ['body' => '<img src="/storage/media/old%20photo/square.webp">']]]);
        $this->page('E share image', [], ['image_id' => $photo->id]);
        $this->page('F other', [['type' => 'rich_text', 'data' => ['body' => '<img src="/storage/media/other.webp">']]]);
        app(SiteSettings::class)->putGroup('seo', ['image_id' => $photo->id]);

        $this->assertSame([
            'A image (page)', 'B beside text (page)', 'C rich text (page)', 'D crop (page)', 'E share image (page)',
            'Logo (Partners)', 'Settings → SEO (share image)',
        ], app(MediaUsage::class)->places(collect([$photo])));
        $this->assertStringContainsString('E share image (page) and 2 more.', (string) app(MediaUsage::class)->warning(collect([$photo])));
    }

    public function test_every_delete_window_says_where_the_file_is_used(): void
    {
        $folder = MediaFolder::query()->create(['name' => 'Events']);
        $used = $this->media('used');
        $unused = $this->media('unused');
        $this->page('Trips', [['type' => 'image', 'data' => ['image_id' => $used->id]]]);

        Livewire::test(EditMedia::class, ['record' => $used->id])->mountAction('delete')->assertMountedActionModalSee('Used on: Trips (page).');
        Livewire::test(EditMedia::class, ['record' => $unused->id])->mountAction('delete')->assertMountedActionModalSee('Not used on the website.');
        Livewire::test(ListMedia::class)
            ->selectTableRecords([$used->id, $unused->id])
            ->mountAction(TestAction::make('delete')->table()->bulk())
            ->assertMountedActionModalSee('Used on: Trips (page).');
        Livewire::test(CuratorPanel::class, ['settings' => []])
            ->mountAction('destroyItem', ['item' => ['id' => $used->id]])
            ->assertMountedActionModalSee('Used on: Trips (page).');

        $used->update(['folder' => 'Events']);
        Livewire::test(ListMedia::class)
            ->mountAction('deleteFolder', ['folder' => $folder->id])
            ->assertMountedActionModalSee('Used on: Trips (page).');
    }

    /**
     * @param  list<array{type: string, data: array<string, mixed>}>  $content
     * @param  array<string, mixed>|null  $seo
     */
    private function page(string $title, array $content, ?array $seo = null): void
    {
        Page::query()->create(['title' => $title, 'slug' => str($title)->slug()->toString(), 'content' => $content, 'seo' => $seo]);
    }

    private function media(string $name): Media
    {
        return Media::withoutEvents(fn (): Media => Media::query()->create([
            'disk' => 'public', 'directory' => 'media', 'visibility' => 'public', 'name' => $name, 'path' => "media/{$name}.webp",
            'width' => 100, 'height' => 100, 'size' => 1000, 'type' => 'image/webp', 'ext' => 'webp',
        ]));
    }
}

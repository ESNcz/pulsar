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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
        $this->page('A slide', [['type' => 'banner', 'data' => ['slides' => [['title' => 'One', 'image_id' => $other->id], ['title' => 'Two', 'image_id' => $photo->id]]]]]);
        $this->page('B beside text', [['type' => 'text_image', 'data' => ['body' => '', 'image_id' => (string) $photo->id]]]);
        $this->page('C rich text', [['type' => 'rich_text', 'data' => ['body' => '<img src="/storage/media/old%20photo.webp">']]]);
        $this->page('D crop', [['type' => 'rich_text', 'data' => ['body' => '<img src="/storage/media/old%20photo/square.webp">']]]);
        $this->page('E share image', [], ['image_id' => $photo->id]);
        $this->page('F gallery', [['type' => 'gallery', 'data' => ['image_ids' => [$other->id, $photo->id]]]]);
        $this->page('G html', [['type' => 'html', 'data' => ['html' => "<img src='/storage/media/old%20photo.webp'>", 'css' => null]]]);
        $this->page('H css', [['type' => 'html', 'data' => ['html' => '<p>Trip</p>', 'css' => 'p { background: url(http://localhost/storage/media/old%20photo.webp) }']]]);
        $this->page('I other', [['type' => 'rich_text', 'data' => ['body' => '<img src="/storage/media/other.webp">']]]);
        app(SiteSettings::class)->putGroup('seo', ['image_id' => $photo->id]);

        $this->assertSame([
            'A image' => 'Page', 'A slide' => 'Page', 'B beside text' => 'Page', 'C rich text' => 'Page', 'D crop' => 'Page', 'E share image' => 'Page', 'F gallery' => 'Page', 'G html' => 'Page', 'H css' => 'Page',
            'Logo' => 'Partners', 'Settings → SEO' => 'Share image',
        ], array_column(app(MediaUsage::class)->places(collect([$photo])), 'type', 'title'));
    }

    public function test_rich_text_follows_a_renamed_or_replaced_file(): void
    {
        $upload = UploadedFile::fake()->image('photo.webp', 100, 100);
        $image = (string) file_get_contents($upload->getPathname());
        Storage::disk('public')->put('media/photo.webp', $image);
        Storage::disk('public')->put('media/photo/square.webp', $image);
        $photo = $this->media('photo');
        Media::withoutEvents(fn () => $photo->update(['curations' => [['curation' => ['path' => 'media/photo/square.webp', 'disk' => 'public', 'directory' => 'photo']]]]));
        $body = '<p>Trip</p><img alt="a" src="/storage/media/photo.webp"><img src="/storage/media/photo/square.webp"><img src="/storage/media/photo-2.webp">';
        $this->page('Trips', [['type' => 'rich_text', 'data' => ['body' => $body]]]);
        $news = ContentCollection::query()->create(['name' => 'News', 'prefix' => 'news']);
        $entry = $news->entries()->create(['title' => 'Trip', 'content' => [['type' => 'rich_text', 'data' => ['body' => $body]]]]);
        $custom = $news->entries()->create(['title' => 'Custom', 'content' => [['type' => 'html', 'data' => ['html' => "<img src='/storage/media/photo.webp'>", 'css' => 'p { background: url(/storage/media/photo.webp) }']]]]);
        $this->travel(1)->hours();

        Livewire::test(EditMedia::class, ['record' => $photo->id])
            ->fillForm(['name' => 'welcome-week'])
            ->call('save')
            ->assertHasNoFormErrors();

        Storage::disk('public')->assertExists(['media/welcome-week.webp', 'media/welcome-week/square.webp']);
        $renamed = '<p>Trip</p><img alt="a" src="/storage/media/welcome-week.webp"><img src="/storage/media/welcome-week/square.webp"><img src="/storage/media/photo-2.webp">';
        $page = Page::query()->sole();
        $this->assertSame($renamed, $page->content[0]['data']['body']);
        $this->assertSame($renamed, $entry->refresh()->content[0]['data']['body']);
        $this->assertSame(['html' => "<img src='/storage/media/welcome-week.webp'>", 'css' => 'p { background: url(/storage/media/welcome-week.webp) }'], $custom->refresh()->content[0]['data']);
        $this->assertTrue($page->updated_at->lt(now()->subMinutes(30)));

        // Replaced by a file of another type: same name, new extension.
        Storage::disk('public')->put('media/new.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');
        $replaced = Media::query()->findOrFail($photo->id);
        $replaced->file = ['disk' => 'public', 'directory' => 'media', 'visibility' => 'public', 'name' => 'new', 'path' => 'media/new.svg', 'ext' => 'svg', 'type' => 'image/svg+xml', 'size' => 40, 'width' => null, 'height' => null];
        $replaced->save();

        $this->assertStringContainsString('src="/storage/media/welcome-week.svg"', $page->refresh()->content[0]['data']['body']);
    }

    public function test_every_delete_window_says_where_the_file_is_used(): void
    {
        $folder = MediaFolder::query()->create(['name' => 'Events']);
        $used = $this->media('used');
        $unused = $this->media('unused');
        $this->page('Trips & <b>fun</b>', [['type' => 'image', 'data' => ['image_id' => $used->id]]]);
        $partners = ContentCollection::query()->create(['name' => 'Partners', 'prefix' => 'partners']);
        $entry = $partners->entries()->create(['title' => 'Acme', 'image_id' => $used->id]);
        $links = ['href="'.url('/admin/pages/'.Page::query()->sole()->id.'/edit').'"', 'Trips &amp; &lt;b&gt;fun&lt;/b&gt;</a>',
            'href="'.url("/admin/collections/{$partners->id}/entries/{$entry->id}/edit").'"', 'Acme</a>'];

        Livewire::test(EditMedia::class, ['record' => $used->id])->mountAction('delete')->assertMountedActionModalSee($links, escape: false);
        Livewire::test(EditMedia::class, ['record' => $unused->id])->mountAction('delete')->assertMountedActionModalSee('Not used on the website.');
        Livewire::test(ListMedia::class)
            ->selectTableRecords([$used->id, $unused->id])
            ->mountAction(TestAction::make('delete')->table()->bulk())
            ->assertMountedActionModalSee($links, escape: false);
        Livewire::test(CuratorPanel::class, ['settings' => []])
            ->mountAction('destroyItem', ['item' => ['id' => $used->id]])
            ->assertMountedActionModalSee($links, escape: false);

        $used->update(['folder' => 'Events']);
        Livewire::test(ListMedia::class)
            ->mountAction('deleteFolder', ['folder' => $folder->id])
            ->assertMountedActionModalSee($links, escape: false);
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

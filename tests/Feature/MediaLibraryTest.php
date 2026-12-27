<?php

namespace Tests\Feature;

use App\Auth\EnvAdmin;
use App\Filament\Resources\Media\Pages\CreateMedia;
use App\Filament\Resources\Media\Pages\EditMedia;
use App\Models\Media;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->actingAs(new EnvAdmin('admin', Hash::make('secret')), 'pulsar');
    }

    public function test_media_pages_render(): void
    {
        $media = $this->storeImage();

        $this->get('/admin/media')->assertOk();
        $this->get('/admin/media/create')->assertOk();
        $this->get("/admin/media/{$media->getKey()}/edit")->assertOk();
    }

    public function test_images_are_served_only_through_signed_urls(): void
    {
        $media = $this->storeImage();

        $this->get($media->thumbnail_url)
            ->assertOk()
            ->assertHeader('Content-Type', 'image/webp');

        $this->get('/curator/'.$media->path.'?w=200')->assertForbidden();
    }

    public function test_the_form_has_only_the_texts_that_are_used_and_keeps_the_others(): void
    {
        $media = $this->storeImage();
        $media->update(['caption' => 'Typed before']);

        Livewire::test(EditMedia::class, ['record' => $media->getKey()])
            ->assertFormFieldExists('alt')
            ->assertFormFieldDoesNotExist('caption')
            ->assertFormFieldDoesNotExist('description')
            ->assertSeeInOrder(['Location &nbsp;', 'aria-label="The folder this file', 'Alternative text', 'aria-label="Describe what is in the photo', 'Internal title', 'aria-label="Only for finding the file'], false)
            ->fillForm(['title' => 'Board 2026'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(['Board 2026', 'Typed before'], [$media->refresh()->title, $media->caption]);
    }

    public function test_the_website_offers_smaller_versions_of_images(): void
    {
        $media = $this->storeImage(1200, 900);
        $versions = collect(explode(', ', (string) $media->srcset()))->mapWithKeys(fn (string $version): array => [Str::after($version, ' ') => Str::before($version, ' ')]);

        $this->assertSame(['320w', '640w', '960w', '1200w'], $versions->keys()->all());
        $this->assertSame($media->url, $versions['1200w']);

        $response = $this->get($versions['320w'])->assertOk()->assertHeader('Content-Type', 'image/webp');
        $this->assertSame([320, 240], array_slice((array) getimagesizefromstring($response->streamedContent()), 0, 2));

        $media->size++;
        $this->assertStringNotContainsString($versions['320w'], (string) $media->srcset(), 'A replaced file needs new addresses.');
    }

    public function test_small_images_svg_and_gif_have_no_smaller_versions(): void
    {
        $this->assertNull($this->storeImage(300, 200)->srcset());

        foreach (['svg', 'gif'] as $ext) {
            $this->assertNull((new Media)->forceFill(['ext' => $ext, 'width' => 1200, 'height' => 900, 'path' => "logo.{$ext}"])->srcset(), $ext);
        }
    }

    public function test_uploaded_images_become_webp_within_1920px_and_1mb(): void
    {
        $media = $this->storeImage(4000, 3000);

        $this->assertSame('webp', $media->ext);
        $this->assertSame('image/webp', $media->type);
        $this->assertSame('media/team.webp', $media->path);
        $this->assertSame([1920, 1440], [$media->width, $media->height]);
        $this->assertLessThanOrEqual(1024 * 1024, $media->size);
        $this->assertNull($media->exif);

        Storage::disk('public')->assertExists('media/team.webp');
        $this->assertSame(['media/team.webp'], Storage::disk('public')->files('media'));
        $this->assertSame('webp', $media->fresh()?->ext);
    }

    public function test_media_urls_are_relative_to_the_current_site(): void
    {
        $this->assertStringStartsWith('/storage/media/', $this->storeImage()->url);
    }

    public function test_an_upload_keeps_its_file_name_as_name_and_title(): void
    {
        Livewire::test(CreateMedia::class)
            ->fillForm(['file' => UploadedFile::fake()->image('Team Photo.jpg', 2400, 1600)])
            ->call('create')
            ->assertHasNoFormErrors();

        $media = Media::query()->sole();

        $this->assertSame('team-photo', $media->name);
        $this->assertSame('Team Photo', $media->title);
        $this->assertSame('webp', $media->ext);
        $this->assertStringEndsWith('team-photo.webp', $media->path);
        $this->assertSame([1920, 1280], [$media->width, $media->height]);
        Storage::disk('public')->assertExists($media->path);
    }

    public function test_the_upload_field_explains_the_conversion(): void
    {
        $this->get('/admin/media/create')
            ->assertOk()
            ->assertSee('converted to WebP after upload');
    }

    public function test_svg_files_are_left_alone(): void
    {
        Storage::disk('public')->put('media/logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>');

        $media = Media::create([
            'disk' => 'public', 'directory' => 'media', 'visibility' => 'public',
            'name' => 'logo', 'path' => 'media/logo.svg', 'size' => 40,
            'type' => 'image/svg+xml', 'ext' => 'svg',
        ]);

        $this->assertSame('media/logo.svg', $media->fresh()?->path);
    }

    public function test_edit_page_has_all_actions_in_the_header(): void
    {
        $media = $this->storeImage();

        Livewire::test(EditMedia::class, ['record' => $media->getKey()])
            ->assertOk()
            ->assertActionVisible('save')
            ->assertActionVisible('cancel')
            ->assertActionVisible('delete')
            ->assertActionVisible('preview')
            // Curator's crops are switched off: the website does not use them.
            ->assertDontSee('Curation')
            ->callAction('delete')
            ->assertRedirect();

        $this->assertModelMissing($media);
        $this->get('/admin/media/create')->assertOk()->assertSee('form="form"', escape: false);
    }

    public function test_a_photo_has_a_focus_point_until_its_picture_is_replaced(): void
    {
        $photo = $this->storeImage();
        $this->assertSame('50% 50%', $photo->objectPosition());

        $edit = Livewire::test(EditMedia::class, ['record' => $photo->getKey()])->assertSee('Focus point');
        $edit->fillForm(['focus_point' => '50,20;color:red'])->call('save')->assertHasFormErrors(['focus_point' => 'regex']);
        $edit->fillForm(['focus_point' => '35,20'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('35% 20%', $photo->refresh()->objectPosition());

        $edit->assertSeeInOrder(['Location', 'Meta'])->fillForm(['folder' => null, 'alt' => 'Team'])->call('save')->assertHasNoFormErrors();
        $this->assertSame('Team', $photo->refresh()->alt);

        $photo->update(['alt' => 'Board']);
        $this->assertSame('35,20', $photo->refresh()->focus_point);

        $photo->update(['size' => 12345, 'width' => 300]);
        $this->assertNull($photo->refresh()->focus_point);
    }

    private function storeImage(int $width = 640, int $height = 480): Media
    {
        $path = UploadedFile::fake()->image('team.jpg', $width, $height)->store('media', 'public');

        return Media::create([
            'disk' => 'public',
            'directory' => 'media',
            'visibility' => 'public',
            'name' => 'team',
            'path' => $path,
            'width' => $width,
            'height' => $height,
            'size' => Storage::disk('public')->size($path),
            'type' => 'image/jpeg',
            'ext' => 'jpg',
            'alt' => 'Team photo',
        ]);
    }
}

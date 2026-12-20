<?php

namespace App\Providers;

use App\Auth\EnvUserProvider;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Livewire\CuratorPanel;
use App\Models\Media;
use App\Setup\ApplicationKey;
use App\Setup\SectionDirectory;
use App\Support\ImageOptimizer;
use App\Support\Organisation;
use App\Support\SiteLayout;
use App\Support\SiteSettings;
use App\Updates\UpdateStore;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Awcodes\Curator\Components\Forms\Uploader;
use Awcodes\Curator\Enums\MimeType;
use Awcodes\Curator\Facades\Curator;
use Awcodes\Curator\Models\Media as CuratorMedia;
use Filament\Actions\Action;
use Filament\Support\Facades\FilamentView;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\View\TablesRenderHook;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // A fresh site needs no prepared .env: the first visit to /setup creates it with a key.
        if (! $this->app->runningInConsole()) {
            $key = ApplicationKey::ensure(
                config('app.key'),
                (bool) config('pulsar.installed'),
                $this->app->environmentFilePath(),
                base_path('.env.example'),
            );

            if ($key !== null) {
                config(['app.key' => $key]);
            }
        }

        $this->app->scoped(SiteSettings::class);
        $this->app->bind(SiteLayout::class, fn (): SiteLayout => SiteLayout::current());
        $this->app->bind(UpdateStore::class, fn (): UpdateStore => UpdateStore::current());
        $this->app->scoped(Organisation::class, fn (): Organisation => new Organisation(SectionDirectory::bundled()));
        // Curator creates media via App::make(its Media) – use ours (folders, WebP conversion) everywhere.
        $this->app->bind(CuratorMedia::class, Media::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Auth::provider('env-admin', fn (Application $app): EnvUserProvider => new EnvUserProvider(
            hasher: $app->make('hash'),
            username: $this->stringConfig('pulsar.admin.username'),
            passwordHash: $this->stringConfig('pulsar.admin.password_hash'),
        ));

        // Phone photos are often 3–8 MB; they are shrunk to WebP (≤ 1 MB) right after upload.
        Curator::maxSize('10240'); // KB

        // Files are stored as a slug of their original name (readable URLs); the title defaults to it too.
        Curator::preserveFilenames(true);

        if (ImageOptimizer::canReadHeic()) {
            Curator::acceptedFileTypes([...MimeType::defaults(), ...ImageOptimizer::HEIC_MIME_TYPES]);
        }

        Media::saved(fn (Media $media) => app(ImageOptimizer::class)->optimize($media));

        // Media picker whose search also matches folder names.
        Livewire::component('curator-panel', CuratorPanel::class);

        FilamentView::registerRenderHook(
            TablesRenderHook::TOOLBAR_START,
            fn (): View => view('filament.media.files-heading'),
            scopes: ListMedia::class,
        );

        Uploader::configureUsing(fn (Uploader $uploader): Uploader => $uploader->helperText(ImageOptimizer::uploadHelp()));

        // Curator hides its button once a single-file picker is filled: offer the same media modal as "Replace"
        // (fields without a visible label, like the partner logo, get a menu in their section instead).
        CuratorPicker::configureUsing(fn (CuratorPicker $picker): CuratorPicker => $picker->hintAction(
            fn (CuratorPicker $component): ?Action => self::isFilledSinglePicker($component)
                ? $component->getPickerAction()->name('replaceMedia')->label('Replace')->link()->icon(Heroicon::ArrowPath)
                : null,
        ));
    }

    private static function isFilledSinglePicker(CuratorPicker $picker): bool
    {
        return ! $picker->isMultiple() && ! $picker->isLabelHidden() && filled($picker->getState());
    }

    private function stringConfig(string $key): ?string
    {
        $value = config($key);

        return is_string($value) ? $value : null;
    }
}

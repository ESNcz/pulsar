<?php

namespace App\Providers;

use App\Auth\EnvUserProvider;
use App\Filament\Resources\Media\Pages\ListMedia;
use App\Livewire\CuratorPanel;
use App\Models\Media;
use App\Setup\ApplicationKey;
use App\Support\Esn\EsnAccounts;
use App\Support\Esn\EsnData;
use App\Support\ImageOptimizer;
use App\Support\MediaUsage;
use App\Support\MovedMedia;
use App\Support\Organisation;
use App\Support\SiteLayout;
use App\Support\SiteSettings;
use App\Updates\UpdateStore;
use App\View\Composers\SiteComposer;
use Awcodes\Curator\Components\Forms\CuratorPicker;
use Awcodes\Curator\Components\Forms\Uploader;
use Awcodes\Curator\Enums\MimeType;
use Awcodes\Curator\Facades\Curator;
use Awcodes\Curator\Models\Media as CuratorMedia;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Support\Facades\FilamentView;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\View\TablesRenderHook;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Activitylog\Support\CauserResolver;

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
        // The .env admin is no database record, which the activity log's causer columns need – App\Models\Activity
        // records the username in `properties.by` instead.
        $this->app->afterResolving(CauserResolver::class, fn (CauserResolver $resolver) => $resolver->resolveUsing(fn (): null => null));
        $this->app->singleton(EsnData::class, fn (): EsnData => new EsnData(new EsnAccounts, storage_path('app/private/pulsar/esn')));
        $this->app->scoped(Organisation::class);
        // Curator creates media via App::make(its Media) – use ours (folders, WebP conversion) everywhere.
        $this->app->bind(CuratorMedia::class, Media::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->logSignIns();

        view()->composer('components.site.layout', SiteComposer::class);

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

        // Every place a file can be deleted: its edit page, several at once in the library, the media picker.
        Curator::configureDeleteActionsUsing(fn (Action $action): Action => $action->modalDescription(function (Action $action): string {
            $media = $action instanceof BulkAction ? $action->getSelectedRecords() : collect([$action->getRecord()]);

            return app(MediaUsage::class)->warning(collect($media->all())->whereInstanceOf(Media::class)->values())
                ?? 'Not used on the website. Deleted files cannot be restored.';
        }));

        Media::saved(function (Media $media): void {
            $before = MovedMedia::savedPaths($media);

            app(ImageOptimizer::class)->optimize($media);
            app(MovedMedia::class)->follow($media, $before);
        });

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

    /**
     * Sign-ins, sign-outs and failed sign-ins to /admin go into the activity log (never the password). A failure
     * to log is only reported – it never blocks signing in.
     */
    private function logSignIns(): void
    {
        Event::listen(Login::class, function (Login $event): void {
            if ($event->guard === 'pulsar') {
                rescue(fn () => activity()->event('login')->withProperty('by', (string) $event->user->getAuthIdentifier())->log('Signed in'));
            }
        });

        Event::listen(Logout::class, function (Logout $event): void {
            if ($event->guard === 'pulsar' && $event->user !== null) {
                rescue(fn () => activity()->event('logout')->withProperty('by', (string) $event->user->getAuthIdentifier())->log('Signed out'));
            }
        });

        Event::listen(Failed::class, function (Failed $event): void {
            if ($event->guard === 'pulsar') {
                rescue(fn () => activity()->event('login_failed')
                    ->withProperties(['by' => 'guest', 'username' => Str::limit((string) ($event->credentials['username'] ?? ''), 100), 'ip' => request()->ip()])
                    ->log('Failed sign-in'));
            }
        });
    }
}

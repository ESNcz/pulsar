<?php

namespace App\Filament\Pages;

use App\Support\ReleaseInfo;
use App\Support\SiteLayout;
use App\Updates\Release;
use App\Updates\UpdateChecker;
use App\Updates\UpdateLog;
use App\Updates\Updater;
use App\Updates\UpdateStore;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\View\View;
use RuntimeException;
use UnitEnum;

/**
 * Installed and latest version, the update flow and its history. The page never runs an update itself:
 * "Update" only records the admin's approval; the scheduler (cron) runs `pulsar:update --approved` within
 * a minute, in the CLI.
 */
class Updates extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedArrowPathRoundedSquare;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 3;

    protected static ?string $title = 'Updates';

    protected static ?string $slug = 'settings/updates';

    /** Without a scheduler run for this long, the page warns that the cron entry is missing. */
    private const SCHEDULER_STALE_MINUTES = 5;

    public function content(Schema $schema): Schema
    {
        $store = UpdateStore::current();
        $installed = ReleaseInfo::current();
        $check = $store->lastCheck();
        $newer = $this->newerRelease();

        return $schema->components([
            ...$this->notices($store, $newer),
            Section::make('Version')
                ->columns(['md' => 2])
                ->schema([
                    TextEntry::make('installed')
                        ->label('Installed')
                        ->state($installed->version() ?? 'unknown')
                        ->badge()
                        ->color($newer === null ? 'success' : 'warning'),
                    TextEntry::make('last_update')
                        ->label('Installed or updated')
                        ->state($installed->lastUpdate())
                        ->dateTime()
                        ->placeholder('—'),
                    TextEntry::make('latest')
                        ->label('Latest release')
                        ->state($store->latestRelease()?->version)
                        ->url($store->latestRelease()?->url, shouldOpenInNewTab: true)
                        ->helperText($newer === null ? null : 'Update available')
                        ->placeholder('Not checked yet'),
                    TextEntry::make('checked_at')
                        ->label('Last checked')
                        ->state(isset($check['checked_at']) ? CarbonImmutable::parse($check['checked_at']) : null)
                        ->since()
                        ->dateTimeTooltip()
                        ->helperText(isset($check['error']) ? 'Failed: '.$check['error'] : null)
                        ->placeholder('Never'),
                ]),
            Section::make("What's new in {$newer?->version}")
                ->visible($newer !== null && filled($newer->notes))
                ->collapsible()
                ->schema([
                    TextEntry::make('notes')
                        ->hiddenLabel()
                        ->state($newer?->notes)
                        ->markdown(),
                ]),
            Section::make('History')
                ->description('Update logs are kept in storage/logs/updates.')
                ->visible($store->history() !== [])
                ->schema(array_map($this->historyEntry(...), $store->history(), array_keys($store->history()))),
        ]);
    }

    /**
     * @return list<Callout>
     */
    private function notices(UpdateStore $store, ?Release $newer): array
    {
        $notices = [];
        $lastBeat = $store->lastBeat();

        if ($lastBeat === null || $lastBeat->lt(CarbonImmutable::now()->subMinutes(self::SCHEDULER_STALE_MINUTES))) {
            $layout = SiteLayout::current();
            $artisan = ($layout->usesReleases() ? $layout->currentLink() : base_path()).'/artisan';

            $notices[] = Callout::make('The scheduler is not running')
                ->warning()
                ->description("Without it there is no daily update check and approved updates never start. Add this cron entry, as the user PHP runs the site as (php = the PHP 8.5 command line, e.g. php8.5): * * * * * php {$artisan} schedule:run".($lastBeat ? ' (last run '.$lastBeat->diffForHumans().')' : ''));
        }

        $request = $store->request();
        $status = $store->status();

        if ($request !== null) {
            $notices[] = Callout::make("Update to {$request['version']} approved")
                ->info()
                ->description('It starts within a minute, when the scheduler runs next. This page refreshes by itself.')
                ->extraAttributes($this->reloadOnProgress($store));
        } elseif (($status['state'] ?? null) === 'running') {
            $notices[] = Callout::make("Updating to {$status['to']} …")
                ->info()
                ->description('Current step: '.$status['step'].'. Do not change the site files meanwhile. This page refreshes by itself.')
                ->extraAttributes($this->reloadOnProgress($store));
        } elseif ($status !== null && isset($status['finished_at']) && CarbonImmutable::parse($status['finished_at'])->gt(CarbonImmutable::now()->subDay())) {
            $notices[] = match ($status['state']) {
                'succeeded' => Callout::make($status['message'] ?? 'Updated')->success(),
                'rolled_back' => Callout::make("Update to {$status['to']} failed and was rolled back")
                    ->danger()
                    ->description(($status['message'] ?? '').' The site runs the previous version with the database from before the update.'),
                default => Callout::make('Update '.($status['to'] ? "to {$status['to']} " : '').'failed')
                    ->danger()
                    ->description(($status['message'] ?? '').' See the log under History.'),
            };
        }

        if ($newer !== null && $request === null && ($status['state'] ?? null) !== 'running' && ($problems = app(Updater::class)->problems()) !== []) {
            $notices[] = Callout::make('This site cannot be updated from here')
                ->warning()
                ->description(implode(' ', $problems));
        }

        return $notices;
    }

    /**
     * Asks the progress endpoint every 3 seconds and reloads the whole page when the update moved on (new step, done,
     * new version) – a full reload also loads the new release's scripts. Failed requests (the site is briefly in
     * maintenance during the switch) are ignored.
     *
     * @return array<string, string>
     */
    private function reloadOnProgress(UpdateStore $store): array
    {
        return [
            'data-progress-url' => route('filament.admin.updates.progress'),
            'data-progress' => $store->progress(),
            'x-data' => "{
                init() {
                    const { progressUrl, progress } = this.\$el.dataset;
                    this.timer = setInterval(async () => {
                        try {
                            const response = await fetch(progressUrl, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                            if (! response.ok) return;
                            if ((await response.json()).progress !== progress) {
                                clearInterval(this.timer);
                                window.location.reload();
                            }
                        } catch (error) {}
                    }, 3000);
                },
                destroy() {
                    clearInterval(this.timer);
                },
            }",
        ];
    }

    /**
     * @param  array<string, mixed>  $run
     */
    private function historyEntry(array $run, int $index): TextEntry
    {
        $state = match ($run['state'] ?? null) {
            'succeeded' => 'Succeeded',
            'rolled_back' => 'Rolled back',
            default => 'Failed',
        };

        $entry = TextEntry::make("history_{$index}")
            ->label(CarbonImmutable::parse($run['started_at'])->format('j M Y, H:i'))
            ->state(($run['from'] ?? '?').' → '.($run['to'] ?? '?').' · '.$state)
            ->helperText($run['message'] ?? null)
            ->color($state === 'Succeeded' ? 'success' : 'danger');

        // Updates that never started have no log.
        if (blank($run['log'] ?? null)) {
            return $entry;
        }

        return $entry->suffixAction(
            Action::make("viewLog{$index}")
                ->label('View log')
                ->link()
                ->icon(Heroicon::OutlinedDocumentText)
                ->modalHeading('Update log: '.$run['log'])
                ->modalContent(fn (): View => view('filament.update-log', [
                    'log' => ($path = UpdateLog::find((string) $run['log'])) !== null
                        ? (string) file_get_contents($path)
                        : 'The log file no longer exists.',
                ]))
                ->modalWidth('5xl')
                ->modalSubmitAction(false)
                ->modalCancelActionLabel('Close'),
        );
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('checkForUpdates')
                ->label('Check for updates')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->action(function (): void {
                    try {
                        $newer = app(UpdateChecker::class)->check();
                    } catch (RuntimeException $exception) {
                        Notification::make()->danger()->title('Update check failed')->body($exception->getMessage())->send();

                        return;
                    }

                    $newer === null
                        ? Notification::make()->success()->title('Pulsar is up to date')->send()
                        : Notification::make()->warning()->title("Pulsar {$newer->version} is available")->send();
                }),
            Action::make('update')
                ->label(fn (): string => 'Update to '.$this->newerRelease()?->version)
                ->icon(Heroicon::OutlinedArrowUpCircle)
                ->visible(fn (): bool => $this->canApprove())
                ->modalHeading(fn (): string => 'Update Pulsar to '.$this->newerRelease()?->version.'?')
                ->modalDescription('The update runs in the background within a minute of approving. Nothing changes until then, and it can still be cancelled.')
                ->schema(fn (): array => [
                    TextEntry::make('plan')
                        ->hiddenLabel()
                        ->state($this->updatePlan())
                        ->markdown(),
                ])
                ->modalSubmitActionLabel('Approve update')
                ->action(function (): void {
                    $release = $this->newerRelease();

                    if ($release === null || ! $this->canApprove()) {
                        return;
                    }

                    UpdateStore::current()->approve($release->version);
                    activity()->event('update')->withProperty('to', $release->version)->log("Approved the update to {$release->version}");
                    Notification::make()->success()->title("Update to {$release->version} approved")->body('It starts within a minute.')->send();
                }),
            Action::make('cancelUpdate')
                ->label('Cancel update')
                ->color('danger')
                ->icon(Heroicon::OutlinedXMark)
                ->visible(fn (): bool => UpdateStore::current()->request() !== null)
                ->requiresConfirmation()
                ->modalDescription('The approved update has not started yet; cancelling it changes nothing on the site.')
                ->action(function (): void {
                    $version = UpdateStore::current()->request()['version'] ?? null;
                    UpdateStore::current()->clearRequest();
                    activity()->event('update')->withProperty('to', $version)->log("Cancelled the update to {$version}");
                    Notification::make()->success()->title('Update cancelled')->send();
                }),
        ];
    }

    private function newerRelease(): ?Release
    {
        $latest = UpdateStore::current()->latestRelease();

        return $latest?->isNewerThan(ReleaseInfo::current()->version()) ? $latest : null;
    }

    private function canApprove(): bool
    {
        $store = UpdateStore::current();

        return $this->newerRelease() !== null
            && $store->request() === null
            && ($store->status()['state'] ?? null) !== 'running'
            && app(Updater::class)->problems() === [];
    }

    private function updatePlan(): string
    {
        $release = $this->newerRelease();
        $from = ReleaseInfo::current()->version() ?? 'unknown';

        return <<<MD
            **{$from} → {$release?->version}**

            1. **Backup** – the whole database is saved to `storage/app/private/backups`.
            2. **Download** – the release package is downloaded from GitHub and its SHA-256 checksum verified.
            3. **Switch** – the site briefly shows a maintenance page while it switches to the new version.
            4. **Migrate** – database changes of the new version are applied, then the site is back online.
            5. **Check** – the new version's health check must pass.

            If any step fails, Pulsar goes back to the current version and restores the database backup
            automatically. Content edited while the update runs (usually under a minute) may be lost in that case.
            Every step is written to a log shown under *History*.
            MD;
    }
}

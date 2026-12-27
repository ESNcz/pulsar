<?php

namespace App\Filament\Pages;

use App\Filament\Forms\Info;
use App\Support\Esn\EsnAccounts;
use App\Support\Esn\EsnAccountsUnavailable;
use App\Support\Esn\EsnData;
use App\Support\Organisation;
use App\Support\SiteSettings;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Callout;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use UnitEnum;

/**
 * The organisation's data (App\Support\Organisation): typed in here, or fetched from ESN Accounts with the button.
 *
 * @property-read Schema $form
 */
class OrganisationDetails extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingOffice;

    protected static string|UnitEnum|null $navigationGroup = 'Settings';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Organisation';

    protected static ?string $title = 'Organisation';

    protected static ?string $slug = 'settings/organisation';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $this->fillForm();
    }

    public function form(Schema $schema): Schema
    {
        $isSection = fn (Get $get): bool => $get('type') !== Organisation::TYPE_NATIONAL;

        return $schema
            ->statePath('data')
            ->components([
                Section::make('Organisation')
                    ->columns(['md' => 2])
                    ->schema([
                        FileUpload::make('logo')
                            ->disk('public')
                            ->directory(EsnData::LOGO_DIRECTORY)
                            ->image()
                            ->acceptedFileTypes(array_keys(EsnAccounts::LOGO_TYPES))
                            ->maxSize(EsnAccounts::MAX_LOGO_BYTES / 1024)
                            ->helperText('PNG, JPEG, WebP or GIF, up to 5 MB.')
                            ->afterLabel(Info::make('Also the default share image.'))
                            ->columnSpanFull(),
                        TextInput::make('name')
                            ->required()
                            ->maxLength(255)
                            ->afterLabel(Info::make('Used in page titles.')),
                        TextEntry::make('code')
                            ->state(fn (): string => app(Organisation::class)->code() ?? '—')
                            ->afterLabel(Info::make('ESN_ORGANISATION_CODE in .env; used to fetch from ESN Accounts.')),
                        ToggleButtons::make('type')
                            ->options([
                                Organisation::TYPE_SECTION => 'Local section',
                                Organisation::TYPE_NATIONAL => 'National organisation',
                            ])
                            ->default(Organisation::TYPE_SECTION)
                            ->inline()
                            ->required()
                            ->live(),
                        TextInput::make('country')
                            ->maxLength(255),
                        TextInput::make('joined')
                            ->label('Member of ESN since')
                            ->maxLength(32)
                            ->visible($isSection),
                    ]),
                Section::make('Contact')
                    ->columns(['md' => 2])
                    ->schema([
                        TextInput::make('email')
                            ->email()
                            ->maxLength(255),
                        $this->urlInput('website', 'Website'),
                        TextInput::make('street')
                            ->maxLength(255),
                        TextInput::make('postal_code')
                            ->label('Postal code')
                            ->maxLength(32),
                        TextInput::make('city')
                            ->maxLength(255),
                        TextInput::make('cities')
                            ->label('Cities')
                            ->afterLabel(Info::make('Where the section works, comma separated.'))
                            ->maxLength(255)
                            ->visible($isSection),
                        TextInput::make('latitude')
                            ->numeric()
                            ->minValue(-90)
                            ->maxValue(90)
                            ->visible($isSection),
                        TextInput::make('longitude')
                            ->numeric()
                            ->minValue(-180)
                            ->maxValue(180)
                            ->visible($isSection),
                    ]),
                Section::make('University')
                    ->columns(['md' => 2])
                    ->visible($isSection)
                    ->schema([
                        TextInput::make('university_name')
                            ->label('Name')
                            ->maxLength(255),
                        $this->urlInput('university_website', 'Website'),
                    ]),
                Section::make('National organisation')
                    ->description('Linked from the site, next to ESN International and ESNcard.')
                    ->columns(['md' => 2])
                    ->visible($isSection)
                    ->schema([
                        TextInput::make('national_name')
                            ->label('Name')
                            ->placeholder('ESN Czech Republic')
                            ->maxLength(255),
                        $this->urlInput('national_website', 'Website'),
                    ]),
                Section::make('Social media')
                    ->columns(['md' => 2])
                    ->schema([
                        $this->urlInput('facebook', 'Facebook'),
                        $this->urlInput('instagram', 'Instagram'),
                        $this->urlInput('twitter', 'X (Twitter)'),
                        $this->urlInput('video', 'Video'),
                    ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Callout::make('ESN Accounts')
                ->info()
                ->description(function (): string {
                    $fetched = app(SiteSettings::class)->get('organisation.fetched_at');

                    return (is_string($fetched)
                        ? 'Last fetched from ESN Accounts '.CarbonImmutable::parse($fetched)->diffForHumans().'. '
                        : 'Not fetched from ESN Accounts yet. ')
                        .'Edit the data here, or use "Fetch from ESN Accounts" to take it from accounts.esn.org – that replaces the fields changed here.';
                }),
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save'),
        ]);
    }

    public function save(SiteSettings $settings): void
    {
        $state = $this->form->getState();
        $previousLogo = $settings->get('organisation.logo');

        $settings->putGroup('organisation', array_map(
            fn (mixed $value): mixed => blank($value) ? null : $value,
            array_intersect_key($state, Organisation::FIELDS) + array_fill_keys(array_keys(Organisation::FIELDS), null),
        ));

        $this->deleteReplacedLogo($previousLogo, $state['logo'] ?? null);
        app()->forgetInstance(Organisation::class);

        Notification::make()->success()->title('Saved')->send();
    }

    public function fetch(): void
    {
        $code = app(Organisation::class)->code();

        if ($code === null) {
            Notification::make()->danger()->title('ESN_ORGANISATION_CODE is not set')->send();

            return;
        }

        try {
            $changes = EsnData::current()->refresh($code);
        } catch (EsnAccountsUnavailable $exception) {
            Notification::make()->danger()->title('Could not fetch from ESN Accounts')
                ->body($exception->getMessage().' Nothing was changed; try again later or edit the data here.')->persistent()->send();

            return;
        }

        rescue(fn () => activity()->event('esn_fetch')
            ->withProperties(['organisation_code' => $code, 'changes' => $changes])
            ->log('Fetched the organisation data from ESN Accounts'));

        app()->forgetInstance(Organisation::class);
        $this->fillForm();

        (match (true) {
            $changes === ['not_found'] => Notification::make()->warning()->title('Organisation not found')
                ->body("ESN Accounts does not list \"{$code}\" as an active organisation. Nothing was changed.")->persistent(),
            $changes === [] => Notification::make()->success()->title('Everything is up to date'),
            default => Notification::make()->success()->title('Updated from ESN Accounts')
                ->body('Changed: '.collect($changes)->map(fn (string $key): string => Organisation::FIELDS[$key] ?? $key)->implode(', ').'.'),
        })->send();
    }

    /**
     * @return array<Action>
     */
    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Save')
                ->submit('form')
                ->formId('form')
                ->keyBindings(['mod+s']),
            Action::make('fetch')
                ->label('Fetch from ESN Accounts')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('gray')
                ->requiresConfirmation()
                ->modalDescription('Downloads the data and logo from ESN Accounts (accounts.esn.org) and replaces the fields here, including changes made by hand. Unsaved changes are lost.')
                ->modalSubmitActionLabel('Fetch')
                ->action(fn () => $this->fetch()),
        ];
    }

    private function fillForm(): void
    {
        $this->form->fill(app(Organisation::class)->details());
    }

    private function urlInput(string $name, string $label): TextInput
    {
        return TextInput::make($name)
            ->label($label)
            ->url()
            ->regex('~^https?://~i')
            ->validationMessages(['regex' => 'Start with https://.'])
            ->maxLength(2048);
    }

    private function deleteReplacedLogo(mixed $previous, mixed $current): void
    {
        if (is_string($previous) && $previous !== $current && str_starts_with($previous, EsnData::LOGO_DIRECTORY.'/')) {
            Storage::disk('public')->delete($previous);
        }
    }
}

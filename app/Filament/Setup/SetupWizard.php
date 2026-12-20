<?php

namespace App\Filament\Setup;

use App\Setup\DatabaseSettings;
use App\Setup\Installer;
use App\Support\Esn\EsnAccountsUnavailable;
use App\Support\Esn\EsnData;
use App\Support\Organisation;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Exceptions\Halt;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * The /setup wizard: database → section → admin. Same logic as `pulsar:install`.
 *
 * @property-read Schema $form
 */
class SetupWizard extends SimplePage
{
    /**
     * @var array<string, mixed>|null
     */
    public ?array $data = [];

    /** Why the organisation lists come from the release instead of ESN Accounts, if they do. */
    public ?string $esnError = null;

    public function mount(): void
    {
        // The current lists of sections and national organisations, once; kept for the site afterwards.
        if (! EsnData::current()->hasLists()) {
            try {
                EsnData::current()->downloadLists();
            } catch (EsnAccountsUnavailable $exception) {
                $this->esnError = $exception->getMessage();
            }
        }

        $driver = array_key_exists((string) config('database.default'), DatabaseSettings::DRIVERS)
            ? (string) config('database.default')
            : 'mariadb';

        $this->form->fill([
            'database' => [
                'driver' => $driver,
                'host' => config("database.connections.{$driver}.host", '127.0.0.1'),
                'port' => config("database.connections.{$driver}.port", DatabaseSettings::DEFAULT_PORTS[$driver]),
                'database' => config("database.connections.{$driver}.database"),
                'username' => config("database.connections.{$driver}.username"),
            ],
            'section' => ['type' => 'local', 'source' => 'esn'],
            'admin' => ['username' => 'admin'],
        ]);
    }

    public function getTitle(): string|Htmlable
    {
        return 'Set up Pulsar';
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Wizard::make([
                    $this->databaseStep(),
                    $this->sectionStep(),
                    $this->adminStep(),
                ])->submitAction(new HtmlString(Blade::render(
                    '<x-filament::button type="submit">Install</x-filament::button>'
                ))),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([$this->getFormContentComponent()]);
    }

    public function getFormContentComponent(): Component
    {
        return Form::make([EmbeddedSchema::make('form')])
            ->id('form')
            ->livewireSubmitHandler('install');
    }

    public function install(Installer $installer): void
    {
        /** @var array{database: array<string, mixed>, section: array<string, mixed>, organisation?: array<string, mixed>, admin: array{username: string, password: string}} $data */
        $data = $this->form->getState();

        try {
            $warnings = $installer->install(
                database: DatabaseSettings::fromArray($data['database']),
                organisationCode: (string) ($data['section']['code'] ?? ''),
                organisation: EsnData::current()->directory()->isEmpty() || ($data['section']['source'] ?? 'esn') === 'manual'
                    ? [...($data['organisation'] ?? []), 'type' => ($data['section']['type'] ?? 'local') === 'national' ? Organisation::TYPE_NATIONAL : Organisation::TYPE_SECTION]
                    : null,
                adminUsername: $data['admin']['username'],
                adminPassword: $data['admin']['password'],
                siteUrl: url('/'),
            );
        } catch (RuntimeException $exception) {
            Notification::make()
                ->danger()
                ->title('Installation failed')
                ->body($exception->getMessage())
                ->persistent()
                ->send();

            return;
        }

        Notification::make()
            ->success()
            ->title('Pulsar is installed')
            ->body('Sign in with the admin account you just created.')
            ->send();

        foreach ($warnings as $warning) {
            Notification::make()->warning()->title('Not everything worked')->body($warning)->persistent()->send();
        }

        $this->redirect('/admin/login');
    }

    private function databaseStep(): Step
    {
        return Step::make('Database')
            ->description('Connection to an empty database')
            ->columns(2)
            ->schema([
                Select::make('database.driver')
                    ->label('Database')
                    ->options(DatabaseSettings::DRIVERS)
                    ->required()
                    ->native(false)
                    ->live()
                    ->afterStateUpdated(fn (?string $state, Set $set) => $set('database.port', DatabaseSettings::DEFAULT_PORTS[$state] ?? null)),
                TextInput::make('database.host')->label('Host')->required()->maxLength(255),
                TextInput::make('database.port')->label('Port')->required()->integer()->minValue(1)->maxValue(65535),
                TextInput::make('database.database')->label('Database name')->required()->maxLength(64),
                TextInput::make('database.username')->label('Username')->required()->maxLength(255)->autocomplete('off'),
                TextInput::make('database.password')->label('Password')->password()->revealable()->maxLength(255)->autocomplete('new-password'),
            ])
            ->afterValidation(function (Get $get, Installer $installer): void {
                /** @var array<string, mixed> $database */
                $database = $get('database') ?? [];
                $error = $installer->testConnection(DatabaseSettings::fromArray($database));

                if ($error !== null) {
                    Notification::make()
                        ->danger()
                        ->title('Cannot connect to the database')
                        ->body($error)
                        ->persistent()
                        ->send();

                    throw new Halt;
                }
            });
    }

    private function sectionStep(): Step
    {
        $directory = EsnData::current()->directory();

        $byHand = fn (Get $get): bool => $directory->isEmpty() || $get('section.source') === 'manual';
        $isNational = fn (Get $get): bool => $get('section.type') === 'national';

        return Step::make('Organisation')
            ->description('Which ESN section or national organisation is this site for?')
            ->schema([
                ToggleButtons::make('section.type')
                    ->hiddenLabel()
                    ->options([
                        'local' => 'Local section',
                        'national' => 'National organisation',
                    ])
                    ->default('local')
                    ->inline()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('section.code', null)),
                ToggleButtons::make('section.source')
                    ->label('Organisation data')
                    ->options([
                        'esn' => 'From the ESN list',
                        'manual' => 'Enter by hand',
                    ])
                    ->icons(['esn' => Heroicon::OutlinedGlobeAlt, 'manual' => Heroicon::OutlinedPencilSquare])
                    ->default('esn')
                    ->inline()
                    ->live()
                    ->helperText('Either way, everything can be changed later in Settings → Organisation, or fetched from ESN Accounts.')
                    ->visible(! $directory->isEmpty()),
                Text::make(fn (): string => 'ESN Accounts could not be reached ('.$this->esnError.') – the list bundled with this release is used.')
                    ->visible(fn (Get $get): bool => $this->esnError !== null && ! $byHand($get)),
                Text::make('No organisation list available – enter the organisation by hand.')
                    ->visible($directory->isEmpty()),
                Select::make('section.country')
                    ->label('Country')
                    ->options($directory->countries())
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('section.code', null))
                    ->required()
                    ->visible(fn (Get $get): bool => ! $byHand($get) && ! $isNational($get)),
                Select::make('section.code')
                    ->label('Section')
                    ->options(fn (Get $get): array => $directory->sectionsIn($get('section.country')))
                    ->searchable()
                    ->required()
                    ->visible(fn (Get $get): bool => ! $byHand($get) && ! $isNational($get)),
                Select::make('section.code')
                    ->label('National organisation')
                    ->options($directory->nationalOrganisations())
                    ->searchable()
                    ->required()
                    ->visible(fn (Get $get): bool => ! $byHand($get) && $isNational($get)),
                Grid::make(['md' => 2])
                    ->visible($byHand)
                    ->schema([
                        TextInput::make('organisation.name')
                            ->label('Name')
                            ->placeholder(fn (Get $get): string => $isNational($get) ? 'ESN Czech Republic' : 'ESN UCT Prague')
                            ->required()
                            ->maxLength(255),
                        TextInput::make('section.code')
                            ->label(fn (Get $get): string => $isNational($get) ? 'Country code' : 'Section code')
                            ->helperText(fn (Get $get): string => $isNational($get)
                                ? 'Two-letter code of the national organisation, e.g. CZ.'
                                : 'As in ESN Accounts, e.g. CZ-PRAG-VSCHT. Needed to fetch the data later.')
                            ->required()
                            ->regex(Installer::ORGANISATION_CODE_PATTERN),
                        TextInput::make('organisation.country')
                            ->label('Country')
                            ->maxLength(255),
                        TextInput::make('organisation.email')
                            ->label('Email')
                            ->email()
                            ->maxLength(255),
                        TextInput::make('organisation.website')
                            ->label('Website')
                            ->url()
                            ->maxLength(2048),
                        TextInput::make('organisation.street')
                            ->label('Street')
                            ->maxLength(255),
                        TextInput::make('organisation.postal_code')
                            ->label('Postal code')
                            ->maxLength(32),
                        TextInput::make('organisation.city')
                            ->label('City')
                            ->maxLength(255),
                    ]),
            ]);
    }

    private function adminStep(): Step
    {
        return Step::make('Admin')
            ->description('The account for /admin')
            ->schema([
                TextInput::make('admin.username')
                    ->label('Username')
                    ->required()
                    ->alphaDash()
                    ->maxLength(64),
                TextInput::make('admin.password')
                    ->label('Password')
                    ->password()
                    ->revealable()
                    ->copyable(copyMessage: 'Password copied')
                    ->suffixAction(
                        Action::make('generatePassword')
                            ->label('Generate password')
                            ->tooltip('Generate password')
                            ->icon(Heroicon::Sparkles)
                            ->action(function (Set $set): void {
                                $password = Str::password(24, symbols: false);

                                $set('admin.password', $password);
                                $set('admin.password_confirmation', $password);

                                Notification::make()
                                    ->title('Password generated')
                                    ->body('Save it now (copy button or eye icon) – it is stored only as a hash.')
                                    ->success()
                                    ->send();
                            }),
                    )
                    ->autocomplete('new-password')
                    ->required()
                    ->confirmed(),
                TextInput::make('admin.password_confirmation')
                    ->label('Repeat password')
                    ->password()
                    ->revealable()
                    ->autocomplete('new-password')
                    ->required()
                    ->dehydrated(false),
            ]);
    }
}

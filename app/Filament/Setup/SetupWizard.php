<?php

namespace App\Filament\Setup;

use App\Setup\DatabaseSettings;
use App\Setup\Installer;
use App\Setup\SectionDirectory;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Notifications\Notification;
use Filament\Pages\SimplePage;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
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

    public function mount(): void
    {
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
            'section' => ['type' => 'local'],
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
        /** @var array{database: array<string, mixed>, section: array<string, mixed>, admin: array{username: string, password: string}} $data */
        $data = $this->form->getState();

        try {
            $installer->install(
                database: DatabaseSettings::fromArray($data['database']),
                organisationCode: (string) ($data['section']['code'] ?? ''),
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
        $directory = SectionDirectory::bundled();

        $manual = fn (Get $get): bool => $directory->isEmpty() || (bool) $get('section.manual');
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
                Text::make('No bundled organisation list yet – enter the code manually.')
                    ->visible($directory->isEmpty()),
                Toggle::make('section.manual')
                    ->label('Enter the code manually')
                    ->live()
                    ->visible(! $directory->isEmpty()),
                Select::make('section.country')
                    ->label('Country')
                    ->options($directory->countries())
                    ->searchable()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('section.code', null))
                    ->required()
                    ->visible(fn (Get $get): bool => ! $manual($get) && ! $isNational($get)),
                Select::make('section.code')
                    ->label('Section')
                    ->options(fn (Get $get): array => $directory->sectionsIn($get('section.country')))
                    ->searchable()
                    ->required()
                    ->visible(fn (Get $get): bool => ! $manual($get) && ! $isNational($get)),
                Select::make('section.code')
                    ->label('National organisation')
                    ->options($directory->nationalOrganisations())
                    ->searchable()
                    ->required()
                    ->visible(fn (Get $get): bool => ! $manual($get) && $isNational($get)),
                TextInput::make('section.code')
                    ->label(fn (Get $get): string => $isNational($get) ? 'Country code' : 'Section code')
                    ->helperText(fn (Get $get): string => $isNational($get)
                        ? 'Two-letter code of the national organisation, e.g. CZ.'
                        : 'As in the ESN sections list, e.g. AT-WIEN-UAS.')
                    ->required()
                    ->regex(Installer::ORGANISATION_CODE_PATTERN)
                    ->visible($manual),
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

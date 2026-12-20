<?php

namespace App\Console\Commands;

use App\Setup\DatabaseSettings;
use App\Setup\Installer;
use App\Support\Esn\EsnAccountsUnavailable;
use App\Support\Esn\EsnData;
use App\Support\Organisation;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use RuntimeException;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\password;
use function Laravel\Prompts\search;
use function Laravel\Prompts\select;
use function Laravel\Prompts\spin;
use function Laravel\Prompts\text;
use function Laravel\Prompts\warning;

#[Signature('pulsar:install')]
#[Description('Install Pulsar: database, ESN section and admin account (same as the /setup wizard)')]
class InstallCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(Installer $installer): int
    {
        if ($installer->isInstalled()) {
            error('Pulsar is already installed (APP_INSTALLED=true).');

            return self::FAILURE;
        }

        $database = $this->askDatabase($installer);
        [$organisationCode, $organisation] = $this->askOrganisation();
        [$username, $adminPassword] = $this->askAdmin();
        $siteUrl = $this->askSiteUrl();

        if (! confirm('Install now? This runs the migrations and writes .env.')) {
            return self::FAILURE;
        }

        try {
            $warnings = spin(
                fn () => $installer->install($database, $organisationCode, $username, $adminPassword, $siteUrl, $organisation),
                'Installing…',
            );
        } catch (RuntimeException $exception) {
            error($exception->getMessage());

            return self::FAILURE;
        }

        foreach ($warnings as $message) {
            warning($message);
        }

        info("Pulsar is installed. Sign in at /admin as \"{$username}\".");

        return self::SUCCESS;
    }

    private function askDatabase(Installer $installer): DatabaseSettings
    {
        while (true) {
            $driver = (string) select('Database', DatabaseSettings::DRIVERS, default: 'mariadb');

            $database = new DatabaseSettings(
                driver: $driver,
                host: text('Host', default: '127.0.0.1', required: true),
                port: (int) text('Port', default: (string) DatabaseSettings::DEFAULT_PORTS[$driver], required: true, validate: fn (string $value): ?string => ctype_digit($value) ? null : 'Enter a port number.'),
                database: text('Database name', required: true),
                username: text('Database username', required: true),
                password: password('Database password'),
            );

            $error = spin(fn (): ?string => $installer->testConnection($database), 'Testing the connection…');

            if ($error === null) {
                info('Database connection works.');

                return $database;
            }

            error("Cannot connect: {$error}");
        }
    }

    /**
     * The code, and the data typed in (null: taken from the ESN list).
     *
     * @return array{0: string, 1: array<string, string>|null}
     */
    private function askOrganisation(): array
    {
        $esn = EsnData::current();

        if (! $esn->hasLists()) {
            try {
                spin(fn () => $esn->downloadLists(), 'Getting the list of organisations from ESN Accounts…');
            } catch (EsnAccountsUnavailable $exception) {
                warning("ESN Accounts could not be reached ({$exception->getMessage()}) – using the list bundled with this release.");
            }
        }

        $directory = $esn->directory();

        $isNational = select('This site is for', [
            'local' => 'Local section',
            'national' => 'National organisation',
        ], default: 'local') === 'national';

        $fromList = ! $directory->isEmpty() && select('Organisation data', [
            'esn' => 'From the ESN list',
            'manual' => 'Enter by hand',
        ], default: 'esn', hint: 'Everything can be changed later in Settings → Organisation.') === 'esn';

        if ($fromList) {
            $matching = fn (array $options): callable => fn (string $value): array => array_filter(
                $options,
                fn (string $label): bool => str_contains(mb_strtolower($label), mb_strtolower($value)),
            );

            if ($isNational) {
                return [(string) search('National organisation', $matching($directory->nationalOrganisations())), null];
            }

            $cc = (string) search('Country', $matching($directory->countries()));

            return [(string) select('Section', $directory->sectionsIn($cc)), null];
        }

        $code = text(
            label: $isNational ? 'Country code' : 'Section code',
            placeholder: $isNational ? 'CZ' : 'CZ-PRAG-VSCHT',
            required: true,
            validate: fn (string $value): ?string => preg_match(Installer::ORGANISATION_CODE_PATTERN, $value) === 1 ? null : 'Use letters, digits and dashes, e.g. CZ-PRAG-VSCHT.',
            hint: 'As in ESN Accounts; needed to fetch the data later.',
        );

        $optional = fn (string $label, string $placeholder = ''): string => trim(text(label: $label, placeholder: $placeholder));

        return [$code, [
            'type' => $isNational ? Organisation::TYPE_NATIONAL : Organisation::TYPE_SECTION,
            'name' => trim(text(label: 'Name', placeholder: $isNational ? 'ESN Czech Republic' : 'ESN UCT Prague', required: true)),
            'country' => $optional('Country', 'Czechia'),
            'email' => $optional('Email'),
            'website' => trim(text(
                label: 'Website',
                placeholder: 'https://',
                validate: fn (string $value): ?string => $value === '' || preg_match('~^https?://~i', $value) ? null : 'Start with https://',
            )),
            'street' => $optional('Street'),
            'postal_code' => $optional('Postal code'),
            'city' => $optional('City'),
        ]];
    }

    private function askSiteUrl(): string
    {
        return text(
            label: 'Site URL',
            placeholder: 'https://example.org',
            default: (string) config('app.url'),
            required: true,
            validate: fn (string $value): ?string => Installer::isValidSiteUrl(rtrim($value, '/')) ? null : 'Use a full URL, e.g. https://example.org',
            hint: 'The address visitors use (sets APP_URL).',
        );
    }

    /**
     * @return array{0: string, 1: string}
     */
    private function askAdmin(): array
    {
        $username = text(
            label: 'Admin username',
            default: 'admin',
            required: true,
            validate: fn (string $value): ?string => preg_match('/^[A-Za-z0-9_-]+$/', $value) === 1 ? null : 'Use letters, digits, dashes and underscores.',
        );

        if (confirm('Generate a random admin password?', default: true)) {
            $adminPassword = Str::password(24, symbols: false);

            warning("Admin password: {$adminPassword}");
            info('Save it now – it is stored only as a hash.');

            return [$username, $adminPassword];
        }

        $adminPassword = password(
            label: 'Admin password',
            required: true,
        );

        password(
            label: 'Repeat the admin password',
            required: true,
            validate: fn (string $value): ?string => hash_equals($adminPassword, $value) ? null : 'The passwords do not match.',
        );

        return [$username, $adminPassword];
    }
}

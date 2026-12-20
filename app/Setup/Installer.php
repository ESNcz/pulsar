<?php

namespace App\Setup;

use App\Support\EnvFile;
use App\Support\ReleaseInfo;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Throwable;

/**
 * Installs Pulsar: used by both the /setup wizard and `pulsar:install`.
 */
final class Installer
{
    public const string ORGANISATION_CODE_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9-]{1,63}$/';

    private const string TEST_CONNECTION = 'pulsar_setup_test';

    public static function isValidSiteUrl(string $url): bool
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);

        return filter_var($url, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true);
    }

    public function isInstalled(): bool
    {
        return (bool) config('pulsar.installed');
    }

    /**
     * Try to connect; returns the error message, or null when it works.
     */
    public function testConnection(DatabaseSettings $database): ?string
    {
        config(['database.connections.'.self::TEST_CONNECTION => $database->toConnectionConfig()]);

        try {
            DB::connection(self::TEST_CONNECTION)->getPdo();

            return null;
        } catch (Throwable $exception) {
            return $exception->getMessage();
        } finally {
            DB::purge(self::TEST_CONNECTION);
        }
    }

    /**
     * Connect, migrate, then write `.env`. APP_INSTALLED is written last, so a
     * failed step leaves setup unlocked and can simply be run again.
     */
    public function install(
        DatabaseSettings $database,
        string $organisationCode,
        string $adminUsername,
        string $adminPassword,
        string $siteUrl,
    ): void {
        if ($this->isInstalled()) {
            throw new RuntimeException('Pulsar is already installed.');
        }

        if (preg_match(self::ORGANISATION_CODE_PATTERN, $organisationCode) !== 1) {
            throw new RuntimeException('Invalid organisation code.');
        }

        $siteUrl = rtrim($siteUrl, '/');

        if (! self::isValidSiteUrl($siteUrl)) {
            throw new RuntimeException('Invalid site URL – use e.g. https://example.org');
        }

        if ($adminPassword === '') {
            throw new RuntimeException('The admin password must not be empty.');
        }

        if (($error = $this->testConnection($database)) !== null) {
            throw new RuntimeException("Cannot connect to the database: {$error}");
        }

        $this->migrate($database);
        $this->linkStorage();

        $env = $this->envFile();

        // Normally set on the first web request already (ApplicationKey); the CLI install creates it here.
        if (blank(config('app.key'))) {
            $key = ApplicationKey::generate();
            $env->set(['APP_KEY' => $key]);
            config(['app.key' => $key]);
        }

        $env->set([
            ...$database->toEnv(),
            'APP_URL' => $siteUrl,
            'ESN_ORGANISATION_CODE' => strtoupper($organisationCode),
            'ADMIN_USERNAME' => $adminUsername,
            'ADMIN_PASSWORD_HASH' => Hash::make($adminPassword),
        ]);

        ReleaseInfo::current()->markUpdated();
        rescue(fn () => activity()->event('install')
            ->withProperties(['by' => $adminUsername, 'organisation_code' => strtoupper($organisationCode)])
            ->log('Installed Pulsar '.(ReleaseInfo::current()->version() ?? '')));

        $env->set(['APP_INSTALLED' => true]);

        $this->refreshConfigCache();
    }

    /**
     * public/storage → storage/app/public, where uploaded media lives.
     */
    private function linkStorage(): void
    {
        if (file_exists(public_path('storage'))) {
            return;
        }

        if (Artisan::call('storage:link') !== 0 || ! file_exists(public_path('storage'))) {
            throw new RuntimeException('Cannot create the public/storage link: '.trim(Artisan::output()));
        }
    }

    private function migrate(DatabaseSettings $database): void
    {
        config([
            "database.connections.{$database->driver}" => $database->toConnectionConfig(),
            'database.default' => $database->driver,
        ]);

        DB::purge($database->driver);

        $exitCode = Artisan::call('migrate', ['--force' => true]);

        if ($exitCode !== 0) {
            throw new RuntimeException('Migrations failed: '.trim(Artisan::output()));
        }
    }

    private function envFile(): EnvFile
    {
        $path = app()->environmentFilePath();

        if (! is_file($path) && ! copy(base_path('.env.example'), $path)) {
            throw new RuntimeException("Cannot create {$path}. Check file permissions.");
        }

        return new EnvFile($path);
    }

    /**
     * A cached config would keep serving the old values.
     */
    private function refreshConfigCache(): void
    {
        if (app()->configurationIsCached()) {
            Artisan::call('config:cache');
        }
    }
}

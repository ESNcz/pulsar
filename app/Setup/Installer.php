<?php

namespace App\Setup;

use App\Support\EnvFile;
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
    public const int MIN_PASSWORD_LENGTH = 12;

    public const string ORGANISATION_CODE_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9-]{1,63}$/';

    private const string TEST_CONNECTION = 'pulsar_setup_test';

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
    ): void {
        if ($this->isInstalled()) {
            throw new RuntimeException('Pulsar is already installed.');
        }

        if (preg_match(self::ORGANISATION_CODE_PATTERN, $organisationCode) !== 1) {
            throw new RuntimeException('Invalid organisation code.');
        }

        if (mb_strlen($adminPassword) < self::MIN_PASSWORD_LENGTH) {
            throw new RuntimeException('The admin password must be at least '.self::MIN_PASSWORD_LENGTH.' characters.');
        }

        if (($error = $this->testConnection($database)) !== null) {
            throw new RuntimeException("Cannot connect to the database: {$error}");
        }

        $this->migrate($database);

        $env = $this->envFile();

        if (blank(config('app.key'))) {
            Artisan::call('key:generate', ['--force' => true]);
        }

        $env->set([
            ...$database->toEnv(),
            'ESN_ORGANISATION_CODE' => strtoupper($organisationCode),
            'ADMIN_USERNAME' => $adminUsername,
            'ADMIN_PASSWORD_HASH' => Hash::make($adminPassword),
        ]);

        $env->set(['APP_INSTALLED' => true]);

        $this->refreshConfigCache();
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

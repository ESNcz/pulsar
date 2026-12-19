<?php

namespace App\Setup;

/**
 * Database connection entered in the setup wizard or `pulsar:install`.
 */
final readonly class DatabaseSettings
{
    public const array DRIVERS = [
        'mariadb' => 'MariaDB',
        'pgsql' => 'PostgreSQL',
    ];

    public const array DEFAULT_PORTS = [
        'mariadb' => 3306,
        'pgsql' => 5432,
    ];

    public function __construct(
        public string $driver,
        public string $host,
        public int $port,
        public string $database,
        public string $username,
        public string $password,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $driver = (string) ($data['driver'] ?? 'mariadb');

        return new self(
            driver: $driver,
            host: (string) ($data['host'] ?? '127.0.0.1'),
            port: (int) ($data['port'] ?? self::DEFAULT_PORTS[$driver] ?? 3306),
            database: (string) ($data['database'] ?? ''),
            username: (string) ($data['username'] ?? ''),
            password: (string) ($data['password'] ?? ''),
        );
    }

    /**
     * Connection config based on the framework's connection of the same driver.
     *
     * @return array<string, mixed>
     */
    public function toConnectionConfig(): array
    {
        /** @var array<string, mixed> $base */
        $base = config("database.connections.{$this->driver}", []);

        return [
            ...$base,
            'driver' => $this->driver,
            'url' => null,
            'host' => $this->host,
            'port' => $this->port,
            'database' => $this->database,
            'username' => $this->username,
            'password' => $this->password,
        ];
    }

    /**
     * @return array<string, string|int>
     */
    public function toEnv(): array
    {
        return [
            'DB_CONNECTION' => $this->driver,
            'DB_HOST' => $this->host,
            'DB_PORT' => $this->port,
            'DB_DATABASE' => $this->database,
            'DB_USERNAME' => $this->username,
            'DB_PASSWORD' => $this->password,
        ];
    }
}

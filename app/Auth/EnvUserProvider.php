<?php

namespace App\Auth;

use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Hashing\Hasher;
use SensitiveParameter;

/**
 * Resolves the single admin from config('pulsar.admin'), which reads
 * ADMIN_USERNAME and ADMIN_PASSWORD_HASH from `.env`.
 */
final class EnvUserProvider implements UserProvider
{
    public function __construct(
        private readonly Hasher $hasher,
        private readonly ?string $username,
        private readonly ?string $passwordHash,
    ) {}

    public function retrieveById($identifier): ?EnvAdmin
    {
        $admin = $this->admin();

        if ($admin === null || ! is_string($identifier) || ! hash_equals($admin->username, $identifier)) {
            return null;
        }

        return $admin;
    }

    public function retrieveByToken($identifier, #[SensitiveParameter] $token): ?EnvAdmin
    {
        return null;
    }

    public function updateRememberToken(Authenticatable $user, #[SensitiveParameter] $token): void {}

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function retrieveByCredentials(#[SensitiveParameter] array $credentials): ?EnvAdmin
    {
        return $this->retrieveById($credentials['username'] ?? null);
    }

    /**
     * @param  array<string, mixed>  $credentials
     */
    public function validateCredentials(Authenticatable $user, #[SensitiveParameter] array $credentials): bool
    {
        $password = $credentials['password'] ?? null;

        if (! is_string($password) || $password === '') {
            return false;
        }

        return $this->hasher->check($password, $user->getAuthPassword());
    }

    /**
     * The hash lives in `.env` and cannot be rewritten at runtime.
     *
     * @param  array<string, mixed>  $credentials
     */
    public function rehashPasswordIfRequired(Authenticatable $user, #[SensitiveParameter] array $credentials, bool $force = false): void {}

    private function admin(): ?EnvAdmin
    {
        if (blank($this->username) || blank($this->passwordHash)) {
            return null;
        }

        return new EnvAdmin($this->username, $this->passwordHash);
    }
}

<?php

namespace App\Auth;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The single admin account defined in `.env` (no database record).
 */
final class EnvAdmin implements Authenticatable, FilamentUser, HasName
{
    public function __construct(
        public readonly string $username,
        private readonly string $passwordHash,
    ) {}

    public function getAuthIdentifierName(): string
    {
        return 'username';
    }

    public function getAuthIdentifier(): string
    {
        return $this->username;
    }

    public function getAuthPasswordName(): string
    {
        return 'password';
    }

    public function getAuthPassword(): string
    {
        return $this->passwordHash;
    }

    /**
     * "Remember me" is not supported: there is nowhere to store the token.
     */
    public function getRememberToken(): ?string
    {
        return null;
    }

    public function setRememberToken($value): void {}

    public function getRememberTokenName(): string
    {
        return '';
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return true;
    }

    public function getFilamentName(): string
    {
        return $this->username;
    }
}

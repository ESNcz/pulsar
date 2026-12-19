<?php

namespace App\Auth;

use Filament\Models\Contracts\FilamentUser;
use Filament\Models\Contracts\HasAvatar;
use Filament\Models\Contracts\HasName;
use Filament\Panel;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * The single admin account defined in `.env` (no database record).
 */
final class EnvAdmin implements Authenticatable, FilamentUser, HasAvatar, HasName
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

    /**
     * Filament treats users like Eloquent models in a few places (e.g. the
     * notification channel name).
     */
    public function getKey(): string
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

    /**
     * Inline SVG with the username's initial – Filament would otherwise read an
     * Eloquent attribute, and its default provider calls ui-avatars.com.
     */
    public function getFilamentAvatarUrl(): string
    {
        $initial = htmlspecialchars(mb_strtoupper(mb_substr($this->username, 0, 1)), ENT_XML1);

        $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 40 40">'
            .'<rect width="40" height="40" fill="#030712"/>'
            .'<text x="50%" y="50%" dy=".35em" text-anchor="middle" fill="#fff" font-family="sans-serif" font-size="18">'.$initial.'</text>'
            .'</svg>';

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}

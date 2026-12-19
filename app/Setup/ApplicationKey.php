<?php

namespace App\Setup;

use App\Support\EnvFile;
use Throwable;

/**
 * Gives a fresh, not yet installed site an APP_KEY on its first web request, so /setup works
 * without preparing `.env` by hand. Creates `.env` from `.env.example` when it is missing.
 */
final class ApplicationKey
{
    /**
     * A new AES-256 key in Laravel's format ("base64:…").
     */
    public static function generate(): string
    {
        return 'base64:'.base64_encode(random_bytes(32));
    }

    /**
     * @return string|null The new key, or null when nothing was done (already set, installed, or `.env` not writable).
     */
    public static function ensure(?string $currentKey, bool $isInstalled, string $envPath, string $examplePath): ?string
    {
        if (filled($currentKey) || $isInstalled) {
            return null;
        }

        try {
            if (! is_file($envPath) && ! copy($examplePath, $envPath)) {
                return null;
            }

            $key = self::generate();
            (new EnvFile($envPath))->set(['APP_KEY' => $key]);

            return $key;
        } catch (Throwable) {
            // Not writable: /setup reports the missing key and the permissions to fix.
            return null;
        }
    }
}

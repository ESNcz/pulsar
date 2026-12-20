<?php

namespace App\Support;

use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * The site's health, shared by GET /health and `php artisan pulsar:health` (used by the updater).
 */
final class HealthCheck
{
    /**
     * @return array{version: string|null, organisation_code: string|null, last_update: string|null, status: 'ok'|'not_installed'|'error'}
     */
    public static function run(): array
    {
        $release = ReleaseInfo::current();

        return [
            'version' => $release->version(),
            'organisation_code' => config('pulsar.organisation_code'),
            'last_update' => $release->lastUpdate()?->toIso8601String(),
            'status' => self::status(),
        ];
    }

    /**
     * @return 'ok'|'not_installed'|'error'
     */
    private static function status(): string
    {
        if (! config('pulsar.installed')) {
            return 'not_installed';
        }

        try {
            DB::connection()->getPdo();
        } catch (Throwable $exception) {
            report($exception);

            return 'error';
        }

        return 'ok';
    }
}

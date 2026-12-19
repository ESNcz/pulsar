<?php

namespace App\Http\Controllers;

use App\Support\ReleaseInfo;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * GET /health – used by the updater (and monitoring) to check a site.
 *
 * 200 with "status": "ok" when installed and the database answers,
 * otherwise 503 with "not_installed" or "error". Error details are only
 * logged, never shown.
 */
class HealthController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $release = ReleaseInfo::current();

        $status = $this->status();

        return response()->json([
            'version' => $release->version(),
            'organisation_code' => config('pulsar.organisation_code'),
            'last_update' => $release->lastUpdate()?->toIso8601String(),
            'status' => $status,
        ], $status === 'ok' ? 200 : 503)->header('Cache-Control', 'no-store');
    }

    private function status(): string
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

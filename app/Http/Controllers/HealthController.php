<?php

namespace App\Http\Controllers;

use App\Support\HealthCheck;
use Illuminate\Http\JsonResponse;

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
        $health = HealthCheck::run();

        return response()->json($health, $health['status'] === 'ok' ? 200 : 503)
            ->header('Cache-Control', 'no-store');
    }
}

<?php

namespace App\Http\Controllers;

use App\Updates\UpdateStore;
use Illuminate\Http\JsonResponse;

/**
 * GET /admin/settings/updates/progress – asked every few seconds by Settings → Updates while an update is approved
 * or running; the page reloads when the answer changes. A plain JSON request instead of a Livewire poll: during the
 * switch the site is briefly in maintenance (503), and afterwards the new release has new scripts and styles.
 */
class UpdateProgressController extends Controller
{
    public function __invoke(UpdateStore $store): JsonResponse
    {
        return response()->json(['progress' => $store->progress()])
            ->header('Cache-Control', 'no-store');
    }
}

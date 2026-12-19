<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Sends visitors of the admin panel to the setup wizard until Pulsar is installed.
 */
class RedirectIfNotInstalled
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('pulsar.installed')) {
            return redirect()->to('/setup');
        }

        return $next($request);
    }
}

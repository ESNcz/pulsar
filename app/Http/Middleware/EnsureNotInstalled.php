<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The /setup wizard is open to anyone until Pulsar is installed (like Drupal's
 * installer), then gone (404) for good.
 */
class EnsureNotInstalled
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_if((bool) config('pulsar.installed'), 404);

        return $next($request);
    }
}

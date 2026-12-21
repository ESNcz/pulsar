<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tools for the people running the site (the styleguide): open locally, otherwise only to a logged-in admin. Everyone
 * else gets a 404, so the address is not even revealed.
 */
class AdminOrLocal
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless(app()->isLocal() || auth('pulsar')->check(), 404);

        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex');

        return $response;
    }
}

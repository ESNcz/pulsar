<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages anyone may open but no search engine should list (the styleguide), nor follow their sample links. Do not block
 * them in robots.txt as well: a search engine that may not open the page never sees this header.
 */
class HideFromSearchEngines
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}

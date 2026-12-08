<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Keeps preview copies out of search results. Only the real domain sets SITE_ALLOW_INDEXING=true. */
class BlockIndexing
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! config('site.allow_indexing')) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        }

        return $response;
    }
}

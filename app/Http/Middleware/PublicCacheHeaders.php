<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets browsers and proxies keep public pages for a few minutes.
 */
class PublicCacheHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Audio files set their own, longer caching; posted answers none.
        if ($request->isMethodCacheable() && $response->isSuccessful() && ! $response instanceof BinaryFileResponse) {
            $response->headers->set('Cache-Control', 'public, max-age=300');
        }

        return $response;
    }
}

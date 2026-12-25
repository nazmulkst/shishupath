<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Children's pages: the browser itself blocks inline scripts and anything
 * from another website. Only our own built files run (practice.js). Inline styles stay allowed for the one grid layout
 * in the picture block.
 *
 * Skipped only while the Vite dev server runs locally (public/hot), because
 * it serves CSS from another port. The built image never has that file.
 */
class StrictContentSecurityPolicy
{
    public const POLICY = "default-src 'self'; script-src 'self'; img-src 'self' data:; "
        ."style-src 'self' 'unsafe-inline'; font-src 'self'; object-src 'none'; "
        ."base-uri 'none'; form-action 'self'; frame-ancestors 'none'";

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! app(Vite::class)->isRunningHot()) {
            $response->headers->set('Content-Security-Policy', self::POLICY);
        }

        return $response;
    }
}

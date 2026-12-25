<?php

use App\Http\Middleware\PublicCacheHeaders;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StrictContentSecurityPolicy;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            // Children's pages: no session, no cookies, cacheable.
            Route::middleware('public')->group(base_path('routes/public.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->group('public', [
            SubstituteBindings::class,
            PublicCacheHeaders::class,
            StrictContentSecurityPolicy::class,
        ]);

        // Trusted proxies come from config/trustedproxy.php (TRUSTED_PROXIES).
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

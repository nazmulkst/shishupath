<?php

use App\Http\Middleware\PublicCacheHeaders;
use App\Http\Middleware\SecurityHeaders;
use App\Http\Middleware\StrictContentSecurityPolicy;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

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

        // Parents' pages (routes/web.php). The admin panel has its own login.
        $middleware->redirectGuestsTo(fn (): string => route('login'));
        $middleware->redirectUsersTo(fn (): string => route('parent.home'));

        // Only requests for APP_URL's own host are answered, so a forged Host
        // header never ends up in links or form addresses.
        $middleware->trustHosts(subdomains: false);

        // Trusted proxies come from config/trustedproxy.php (TRUSTED_PROXIES).
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A failed query's message holds the values being saved, such as an
        // email address. Log what failed, never the values.
        $exceptions->report(function (QueryException $e): void {
            Log::error('A database query failed.', [
                'sqlstate' => $e->getCode(),
                'sql' => $e->getSql(),
                'at' => collect($e->getTrace())
                    ->map(fn (array $frame): string => Str::after($frame['file'] ?? '', base_path().'/').':'.($frame['line'] ?? ''))
                    ->first(fn (string $place): bool => Str::startsWith($place, ['app/', 'database/', 'routes/'])),
            ]);
        })->stop();

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Filament\Auth\MultiFactor\Http\Middleware\EnsureMultiFactorAuthenticationIsEnabled;
use Filament\Facades\Filament;
use Illuminate\Http\Request;

/**
 * Reviewers and admins must set up an authenticator app before using the
 * admin panel. Editors may set one up but are not forced to.
 */
class EnsureMfaForPublishers
{
    public function __construct(private EnsureMultiFactorAuthenticationIsEnabled $filamentCheck) {}

    public function handle(Request $request, Closure $next): mixed
    {
        $user = Filament::auth()->user();

        if ($user instanceof User && ($user->role?->requiresMfa() ?? false)) {
            return $this->filamentCheck->handle($request, $next);
        }

        return $next($request);
    }
}

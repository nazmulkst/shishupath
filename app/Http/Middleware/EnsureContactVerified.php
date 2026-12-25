<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Laravel's "verified", but a proven mobile number counts as well as a
 * proven email address.
 */
class EnsureContactVerified
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->hasVerifiedContact()) {
            return redirect()->route('verification.notice');
        }

        return $next($request);
    }
}

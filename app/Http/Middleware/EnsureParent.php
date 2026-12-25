<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * The parents' pages are for parents. Staff belong in the admin panel.
 */
class EnsureParent
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->isParent()) {
            return redirect()->route('filament.admin.pages.dashboard');
        }

        return $next($request);
    }
}

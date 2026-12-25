<?php

namespace App\Support;

use Illuminate\Auth\Events\Login;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * A parent without a password (Google or SMS code only) has no password to
 * type before setting one or deleting the account. Instead they must have
 * signed in a short while ago, so someone who picks up a family phone that
 * was left signed in can't take the account over or delete it.
 */
final class FreshSignIn
{
    public const KEY = 'auth.signed_in_at';

    public const MINUTES = 15;

    /**
     * Every real sign-in (not "remember me" bringing back an old one).
     */
    public static function record(Login $event): void
    {
        if (Auth::guard($event->guard)->viaRemember() || ! app()->bound('session.store')) {
            return;
        }

        session()->put(self::KEY, now()->getTimestamp());
    }

    public static function isFresh(Request $request): bool
    {
        $at = $request->session()->get(self::KEY);

        return is_int($at) && $at >= now()->subMinutes(self::MINUTES)->getTimestamp();
    }

    /**
     * Signs out and asks for a sign-in, then comes back to $back.
     */
    public static function again(Request $request, string $back): RedirectResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        $request->session()->put('url.intended', $back);

        return redirect()->route('login')->with('status', __('parents.sign_in_again'));
    }
}

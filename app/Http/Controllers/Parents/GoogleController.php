<?php

namespace App\Http\Controllers\Parents;

use App\Http\Controllers\Controller;
use App\Support\Google\GoogleParent;
use App\Support\Google\GoogleSignIn;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class GoogleController extends Controller
{
    private const SESSION_KEY = 'google_sign_in';

    public function redirect(Request $request, GoogleSignIn $google): RedirectResponse
    {
        abort_unless(GoogleSignIn::isConfigured(), 404);

        $attempt = $google->newAttempt();
        $request->session()->put(self::SESSION_KEY, $attempt);

        return redirect()->away($google->authorizeUrl($attempt));
    }

    public function callback(Request $request, GoogleSignIn $google, GoogleParent $parents): RedirectResponse
    {
        abort_unless(GoogleSignIn::isConfigured(), 404);

        // Pulled, not read: each attempt can be used once.
        $attempt = $request->session()->pull(self::SESSION_KEY);
        $state = $request->query('state');
        $code = $request->query('code');

        if (! is_array($attempt) || ! is_string($state) || ! hash_equals($attempt['state'], $state) || ! is_string($code)) {
            return $this->failed();
        }

        $identity = $google->identity($code, $attempt);
        $user = $identity === null ? null : $parents->resolve($identity);

        if ($user === null) {
            return $this->failed();
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('parent.home'));
    }

    private function failed(): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['google' => __('parents.google.failed')]);
    }
}

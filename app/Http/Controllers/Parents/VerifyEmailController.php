<?php

namespace App\Http\Controllers\Parents;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Notifications\VerifyParentEmail;
use App\Support\AccountMail;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class VerifyEmailController extends Controller
{
    public function notice(#[CurrentUser] User $user): View|RedirectResponse
    {
        return $user->hasVerifiedContact()
            ? redirect()->route('parent.home')
            : view('parents.verify-email', ['email' => $user->email]);
    }

    public function send(#[CurrentUser] User $user): RedirectResponse
    {
        if ($user->email !== null && ! $user->hasVerifiedEmail()) {
            AccountMail::send(fn () => $user->sendEmailVerificationNotification());
        }

        return back()->with('status', __('parents.verify.sent'));
    }

    /**
     * Works only while signed in as the same parent. Otherwise someone who
     * registered a stranger's address could have the stranger confirm it.
     */
    public function verify(#[CurrentUser] User $user, string $id, string $hash): RedirectResponse
    {
        abort_unless($user->email !== null && $id === (string) $user->id && hash_equals(VerifyParentEmail::hash($user), $hash), 403);

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->route('parent.home')->with('status', __('parents.verify.done'));
    }
}

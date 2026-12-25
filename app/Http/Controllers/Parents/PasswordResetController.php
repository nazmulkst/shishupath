<?php

namespace App\Http\Controllers\Parents;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccountMail;
use App\Support\ParentRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Also how a parent who joined with Google gets a password.
 */
class PasswordResetController extends Controller
{
    public function create(): View
    {
        return view('parents.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        ParentRules::lowercaseEmail($request);
        $data = $request->validate(['email' => ParentRules::email()]);

        AccountMail::send(fn () => Password::sendResetLink(ParentRules::onlyParents(['email' => $data['email']])));

        // The same answer whether or not the account exists.
        return back()->with('status', __('parents.forgot.sent'));
    }

    public function edit(string $token): View
    {
        return view('parents.reset-password', ['token' => $token]);
    }

    public function update(Request $request): RedirectResponse
    {
        ParentRules::lowercaseEmail($request);
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ParentRules::email(),
            'password' => ParentRules::newPassword(),
        ]);

        $status = Password::reset(
            ParentRules::onlyParents(['email' => $data['email'], 'password' => $data['password'], 'token' => $data['token']]),
            function (User $user, string $password): void {
                $user->password = $password;
                // The link reached this mailbox, so the address is proven.
                $user->email_verified_at ??= now();
                $user->signOutEverywhere();
            },
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages(['email' => __('parents.reset.failed')]);
        }

        return redirect()->route('login')->with('status', __('parents.reset.done'));
    }
}

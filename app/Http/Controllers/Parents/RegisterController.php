<?php

namespace App\Http\Controllers\Parents;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\AccountMail;
use App\Support\ParentRules;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisterController extends Controller
{
    public function create(): View
    {
        return view('parents.register');
    }

    public function store(Request $request): RedirectResponse
    {
        ParentRules::lowercaseEmail($request);
        $data = $request->validate([
            'email' => [...ParentRules::email(), 'unique:users,email'],
            'password' => ParentRules::newPassword(),
        ]);

        try {
            // Role is never read from the request: a sign-up is always a parent.
            $user = User::create(['email' => $data['email'], 'password' => $data['password']]);
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => __('validation.unique')]);
        }

        AccountMail::send(fn () => $user->sendEmailVerificationNotification());

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}

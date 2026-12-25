<?php

namespace App\Http\Controllers\Parents;

use App\Http\Controllers\Controller;
use App\Support\ParentRules;
use App\Support\Phone\PhoneNumber;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Mobile number and password.
 */
class PhoneSessionController extends Controller
{
    public function create(): View
    {
        return view('parents.phone-login');
    }

    public function store(Request $request): RedirectResponse
    {
        $request->validate(['phone' => ['required', 'string'], 'password' => ['required', 'string']]);
        $phone = PhoneNumber::normalize($request->input('phone'));

        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => __('parents.phone_code.invalid')]);
        }

        if (! Auth::attempt(ParentRules::onlyParents(['phone' => $phone, 'password' => (string) $request->input('password')]), $request->boolean('remember'))) {
            // The same answer for a wrong password, an unknown number and staff.
            throw ValidationException::withMessages(['phone' => __('parents.phone_login.failed')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('parent.home'));
    }
}

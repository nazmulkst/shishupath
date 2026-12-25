<?php

namespace App\Http\Controllers\Parents;

use App\Http\Controllers\Controller;
use App\Support\ParentRules;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SessionController extends Controller
{
    public function create(): View
    {
        return view('parents.login');
    }

    public function store(Request $request): RedirectResponse
    {
        ParentRules::lowercaseEmail($request);
        $data = $request->validate([
            'email' => ParentRules::email(),
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt(ParentRules::onlyParents(['email' => $data['email'], 'password' => $data['password']]), $request->boolean('remember'))) {
            // The same answer for a wrong password, an unknown address and staff.
            throw ValidationException::withMessages(['email' => __('parents.login.failed')]);
        }

        $request->session()->regenerate();

        return redirect()->intended(route('parent.home'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}

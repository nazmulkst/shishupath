<?php

namespace App\Http\Controllers\Parents;

use App\Http\Controllers\Controller;
use App\Models\ChildProfile;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function show(#[CurrentUser] User $user): View
    {
        $children = $user->childProfiles()->with('schoolClass')->oldest('id')->get();

        return view('parents.home', [
            'email' => $user->email,
            'children' => $children,
            'canAddMore' => $children->count() < ChildProfile::MAX_PER_PARENT,
        ]);
    }

    public function confirmDestroy(#[CurrentUser] User $user): View
    {
        return view('parents.account-delete', ['hasPassword' => $user->password !== null]);
    }

    /**
     * Deletes the parent and, through the database, everything of theirs:
     * children, consents and the Google link.
     */
    public function destroy(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $request->validate([
            'confirm' => ['accepted'],
            'password' => $user->password === null ? ['exclude'] : ['required', 'string', 'current_password'],
        ], ['confirm.accepted' => __('parents.must_confirm')]);

        Auth::logout();

        DB::transaction(function () use ($user): void {
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            DB::table((string) config('session.table'))->where('user_id', $user->id)->delete();
            $user->delete();
        });

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('status', __('parents.account.deleted'));
    }
}

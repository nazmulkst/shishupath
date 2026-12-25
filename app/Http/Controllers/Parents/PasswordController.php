<?php

namespace App\Http\Controllers\Parents;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\ParentRules;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * A parent who signs in with a mobile number sets or changes a password
 * here. Parents with an email address use the emailed link instead.
 */
class PasswordController extends Controller
{
    public const CODE_AT = 'phone_code_at';

    private const CODE_COUNTS_MINUTES = 15;

    public function edit(Request $request, #[CurrentUser] User $user): View
    {
        return view('parents.password', ['needsCurrent' => $this->needsCurrent($request, $user)]);
    }

    public function update(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => $this->needsCurrent($request, $user) ? ['required', 'string', 'current_password'] : ['exclude'],
            'password' => ParentRules::newPassword(),
        ]);

        $user->password = $data['password'];
        $user->save();

        // Every other phone or browser is signed out. This one stays in.
        DB::table((string) config('session.table'))->where('user_id', $user->id)
            ->where('id', '!=', $request->session()->getId())->delete();
        $request->session()->forget(self::CODE_AT);
        Auth::login($user, $request->hasCookie(Auth::guard('web')->getRecallerName()));

        return redirect()->route('parent.home')->with('status', __('parents.password.saved'));
    }

    /**
     * The old password is needed, unless there is none, or the parent has
     * just proven the number with a code (which is how a forgotten password
     * is replaced).
     */
    private function needsCurrent(Request $request, User $user): bool
    {
        if ($user->password === null) {
            return false;
        }

        $codeAt = $request->session()->get(self::CODE_AT);

        return ! is_int($codeAt) || $codeAt < now()->subMinutes(self::CODE_COUNTS_MINUTES)->getTimestamp();
    }
}

<?php

namespace App\Http\Controllers\Parents;

use App\Http\Controllers\Controller;
use App\Models\Consent;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ConsentController extends Controller
{
    public function show(#[CurrentUser] User $user): View
    {
        return view('parents.consent', ['given' => $user->hasCurrentConsent()]);
    }

    public function store(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $request->validate(['agree' => ['accepted']], ['agree.accepted' => __('parents.consent.must_agree')]);

        DB::transaction(function () use ($user): void {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            if (! $user->hasCurrentConsent()) {
                $user->consents()->create(['version' => Consent::CURRENT_VERSION, 'given_at' => now()]);
            }
        });

        return $user->childProfiles()->exists()
            ? redirect()->route('parent.home')->with('status', __('parents.consent.saved'))
            : redirect()->route('children.create');
    }

    /**
     * Without a consent we may not keep the children, so they go too.
     */
    public function destroy(Request $request, #[CurrentUser] User $user): RedirectResponse
    {
        $request->validate(['confirm' => ['accepted']], ['confirm.accepted' => __('parents.must_confirm')]);

        DB::transaction(function () use ($user): void {
            User::query()->whereKey($user->id)->lockForUpdate()->first();

            $user->childProfiles()->delete();
            $user->consents()->active()->update(['withdrawn_at' => now()]);
        });

        return redirect()->route('parent.home')->with('status', __('parents.consent.withdrawn'));
    }
}

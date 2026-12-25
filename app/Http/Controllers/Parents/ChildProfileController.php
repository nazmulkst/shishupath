<?php

namespace App\Http\Controllers\Parents;

use App\Http\Controllers\Controller;
use App\Http\Requests\Parents\ChildProfileRequest;
use App\Models\ChildProfile;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Every action asks ChildProfilePolicy, so a parent reaches only their own.
 */
class ChildProfileController extends Controller
{
    public function create(#[CurrentUser] User $user): View|RedirectResponse
    {
        if (! $user->hasCurrentConsent()) {
            return redirect()->route('parent.consent');
        }

        Gate::authorize('create', ChildProfile::class);

        if ($user->childProfiles()->count() >= ChildProfile::MAX_PER_PARENT) {
            return redirect()->route('parent.home');
        }

        return $this->form(new ChildProfile);
    }

    public function store(ChildProfileRequest $request, #[CurrentUser] User $user): RedirectResponse
    {
        DB::transaction(function () use ($request, $user): void {
            // One at a time per parent, so the limit holds and a consent
            // can't be withdrawn in between.
            User::query()->whereKey($user->id)->lockForUpdate()->first();
            Gate::authorize('create', ChildProfile::class);

            if ($user->childProfiles()->count() >= ChildProfile::MAX_PER_PARENT) {
                throw ValidationException::withMessages(['nickname' => __('parents.children.limit')]);
            }

            $user->childProfiles()->create($request->validated());
        });

        return redirect()->route('parent.home')->with('status', __('parents.children.saved'));
    }

    public function edit(#[CurrentUser] User $user, ChildProfile $child): View|RedirectResponse
    {
        // First: is it theirs? Someone else's child is "not found".
        Gate::authorize('delete', $child);

        if (! $user->hasCurrentConsent()) {
            return redirect()->route('parent.consent');
        }

        Gate::authorize('update', $child);

        return $this->form($child);
    }

    public function update(ChildProfileRequest $request, ChildProfile $child): RedirectResponse
    {
        $child->update($request->validated());

        return redirect()->route('parent.home')->with('status', __('parents.children.saved'));
    }

    public function confirmDestroy(ChildProfile $child): View
    {
        Gate::authorize('delete', $child);

        return view('parents.child-delete', ['child' => $child]);
    }

    public function destroy(ChildProfile $child): RedirectResponse
    {
        Gate::authorize('delete', $child);
        $child->delete();

        return redirect()->route('parent.home')->with('status', __('parents.children.deleted'));
    }

    private function form(ChildProfile $child): View
    {
        return view('parents.child-form', [
            'child' => $child,
            'classes' => SchoolClass::query()->orderBy('level')->get(),
        ]);
    }
}

<?php

namespace App\Support\Google;

use App\Models\SocialAccount;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Finds or creates the parent behind a Google sign-in. Returns null when
 * this Google account may not be used. Never returns staff: they must pass
 * the authenticator check at /admin.
 */
class GoogleParent
{
    public function resolve(GoogleIdentity $identity): ?User
    {
        try {
            return DB::transaction(fn (): ?User => $this->find($identity));
        } catch (UniqueConstraintViolationException) {
            // The same person, twice at once (a double tap).
            return null;
        }
    }

    private function find(GoogleIdentity $identity): ?User
    {
        $linked = SocialAccount::query()
            ->where('provider', SocialAccount::GOOGLE)
            ->where('provider_user_id', $identity->id)
            ->first()?->user;

        if ($linked !== null) {
            return $linked->isParent() ? $linked : null;
        }

        if (! $identity->emailVerified) {
            return null;
        }

        $user = User::query()->whereRaw('lower(email) = ?', [$identity->email])->lockForUpdate()->first();

        if ($user === null) {
            $user = new User(['email' => $identity->email]);
        } elseif (! $user->isParent() || ! $identity->googleRunsMailbox || $user->socialAccounts()->exists()) {
            // An address outside Google may have changed hands since Google
            // checked it, so it can't open an account that already exists.
            return null;
        } elseif (! $user->hasVerifiedEmail()) {
            // Someone typed this address but never proved it was theirs.
            // Drop their password and sessions before the real owner enters.
            $user->password = null;
            $user->signOutEverywhere();
        }

        if (! $user->hasVerifiedEmail()) {
            $user->email_verified_at = now();
        }

        $user->save();
        $user->socialAccounts()->create(['provider' => SocialAccount::GOOGLE, 'provider_user_id' => $identity->id]);

        return $user;
    }
}

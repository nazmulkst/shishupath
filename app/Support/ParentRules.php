<?php

namespace App\Support;

use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

/**
 * Shared rules of the parents' sign-in forms.
 */
class ParentRules
{
    /**
     * @return list<string>
     */
    public static function email(): array
    {
        return ['bail', 'required', 'string', 'max:255', 'email:rfc'];
    }

    /**
     * bcrypt reads only the first 72 characters.
     *
     * @return list<mixed>
     */
    public static function newPassword(): array
    {
        return ['bail', 'required', 'string', 'confirmed', Password::min(10)->max(72)];
    }

    /**
     * Phones capitalise the first letter; an address is the same either way.
     */
    public static function lowercaseEmail(Request $request): void
    {
        $email = $request->input('email');

        if (is_string($email)) {
            $request->merge(['email' => Str::lower(trim($email))]);
        }
    }

    /**
     * Credentials that match a parent only. Staff must sign in at /admin,
     * where the authenticator check is.
     *
     * @param  array<string, string>  $credentials
     * @return array<string, mixed>
     */
    public static function onlyParents(array $credentials): array
    {
        return [...$credentials, 'parents' => fn (Builder $query) => $query->whereNull('role')];
    }
}

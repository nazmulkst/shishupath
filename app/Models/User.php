<?php

namespace App\Models;

use App\Enums\UserRole;
use App\Notifications\ResetParentPassword;
use App\Notifications\VerifyParentEmail;
use Database\Factories\UserFactory;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthentication;
use Filament\Auth\MultiFactor\App\Contracts\HasAppAuthenticationRecovery;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Staff (with a role) and parents (without one). Staff always have an
 * email address. A parent has an email address or a mobile number.
 *
 * @property string|null $email
 * @property string|null $phone
 * @property Carbon|null $phone_verified_at
 * @property UserRole|null $role
 * @property string|null $app_authentication_secret
 * @property array<string>|null $app_authentication_recovery_codes
 */
#[Fillable(['name', 'email', 'phone', 'password', 'role'])]
#[Hidden(['password', 'remember_token', 'app_authentication_secret', 'app_authentication_recovery_codes'])]
class User extends Authenticatable implements FilamentUser, HasAppAuthentication, HasAppAuthenticationRecovery, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Only staff (users with a role) may open the admin panel.
     */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->role !== null;
    }

    public function isParent(): bool
    {
        return $this->role === null;
    }

    /**
     * The address or number the parent signs in with has been proven theirs.
     * A mobile number is proven by the first code, before the account exists.
     */
    public function hasVerifiedContact(): bool
    {
        return $this->hasVerifiedEmail() || ($this->phone !== null && $this->phone_verified_at !== null);
    }

    /**
     * @return HasMany<ChildProfile, $this>
     */
    public function childProfiles(): HasMany
    {
        return $this->hasMany(ChildProfile::class);
    }

    /**
     * @return HasMany<Consent, $this>
     */
    public function consents(): HasMany
    {
        return $this->hasMany(Consent::class);
    }

    /**
     * @return HasMany<SocialAccount, $this>
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    public function hasCurrentConsent(): bool
    {
        return $this->consents()->active()->where('version', Consent::CURRENT_VERSION)->exists();
    }

    /**
     * Ends every open session and "remember me" on all devices.
     */
    public function signOutEverywhere(): void
    {
        $this->setRememberToken(Str::random(60));
        $this->save();

        DB::table((string) config('session.table'))->where('user_id', $this->id)->delete();
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new VerifyParentEmail);
    }

    public function sendPasswordResetNotification(#[SensitiveParameter] $token): void
    {
        $this->notify(new ResetParentPassword($token));
    }

    public function getAppAuthenticationSecret(): ?string
    {
        return $this->app_authentication_secret;
    }

    public function saveAppAuthenticationSecret(#[SensitiveParameter] ?string $secret): void
    {
        $this->app_authentication_secret = $secret;
        $this->save();
    }

    public function getAppAuthenticationHolderName(): string
    {
        return (string) $this->email;
    }

    /**
     * @return ?array<string>
     */
    public function getAppAuthenticationRecoveryCodes(): ?array
    {
        return $this->app_authentication_recovery_codes;
    }

    /**
     * @param  ?array<string>  $codes
     */
    public function saveAppAuthenticationRecoveryCodes(#[SensitiveParameter] ?array $codes): void
    {
        $this->app_authentication_recovery_codes = $codes;
        $this->save();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'phone_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'app_authentication_secret' => 'encrypted',
            'app_authentication_recovery_codes' => 'encrypted:array',
        ];
    }
}

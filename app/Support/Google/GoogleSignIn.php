<?php

namespace App\Support\Google;

use App\Support\AccountUrl;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * "Sign in with Google": the standard OpenID Connect code flow with state,
 * nonce and PKCE. Plain links and server calls only, so no Google script
 * ever runs on our pages. Asks for the email address and nothing else, and
 * keeps none of Google's tokens.
 */
class GoogleSignIn
{
    private const AUTHORIZE_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    public const TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const ISSUERS = ['https://accounts.google.com', 'accounts.google.com'];

    public static function isConfigured(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    /**
     * One-time secrets, kept in the session until Google sends the parent back.
     *
     * @return array{state: string, nonce: string, verifier: string}
     */
    public function newAttempt(): array
    {
        return ['state' => Str::random(40), 'nonce' => Str::random(40), 'verifier' => Str::random(64)];
    }

    /**
     * @param  array{state: string, nonce: string, verifier: string}  $attempt
     */
    public function authorizeUrl(array $attempt): string
    {
        return self::AUTHORIZE_URL.'?'.http_build_query([
            'client_id' => config('services.google.client_id'),
            'redirect_uri' => $this->redirectUri(),
            'response_type' => 'code',
            'scope' => 'openid email',
            'state' => $attempt['state'],
            'nonce' => $attempt['nonce'],
            'code_challenge' => rtrim(strtr(base64_encode(hash('sha256', $attempt['verifier'], true)), '+/', '-_'), '='),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ]);
    }

    /**
     * @param  array{state: string, nonce: string, verifier: string}  $attempt
     */
    public function identity(#[SensitiveParameter] string $code, #[SensitiveParameter] array $attempt): ?GoogleIdentity
    {
        try {
            $response = Http::asForm()->timeout(10)->post(self::TOKEN_URL, [
                'code' => $code,
                'client_id' => config('services.google.client_id'),
                'client_secret' => config('services.google.client_secret'),
                'redirect_uri' => $this->redirectUri(),
                'grant_type' => 'authorization_code',
                'code_verifier' => $attempt['verifier'],
            ]);
        } catch (ConnectionException) {
            Log::warning('Google sign-in: Google could not be reached.');

            return null;
        }

        if (! $response->successful()) {
            Log::warning('Google sign-in: the code was refused.', ['status' => $response->status()]);

            return null;
        }

        return $this->read($response->json('id_token'), $attempt['nonce']);
    }

    /**
     * The token came straight from Google over HTTPS, so per Google's own
     * guide its signature needs no second check. Its claims still do.
     */
    private function read(#[SensitiveParameter] mixed $idToken, string $nonce): ?GoogleIdentity
    {
        $parts = is_string($idToken) ? explode('.', $idToken) : [];
        $json = count($parts) === 3 ? base64_decode(strtr($parts[1], '-_', '+/'), true) : false;
        $claims = $json === false ? null : json_decode($json, true);

        if (! is_array($claims)
            || ! in_array($claims['iss'] ?? null, self::ISSUERS, true)
            || ($claims['aud'] ?? null) !== config('services.google.client_id')
            || ! is_int($claims['exp'] ?? null) || $claims['exp'] <= now()->getTimestamp()
            || ! is_string($claims['nonce'] ?? null) || ! hash_equals($nonce, $claims['nonce'])
            || ! is_string($claims['sub'] ?? null) || $claims['sub'] === ''
            || ! is_string($claims['email'] ?? null) || $claims['email'] === '') {
            Log::warning('Google sign-in: the answer was not valid.');

            return null;
        }

        $email = Str::lower($claims['email']);
        $verified = ($claims['email_verified'] ?? false) === true;

        return new GoogleIdentity(
            id: $claims['sub'],
            email: $email,
            emailVerified: $verified,
            googleRunsMailbox: $verified && (str_ends_with($email, '@gmail.com') || filled($claims['hd'] ?? null)),
        );
    }

    private function redirectUri(): string
    {
        return AccountUrl::to(route('google.callback', absolute: false));
    }
}

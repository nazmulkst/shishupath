<?php

namespace Tests\Feature\Parents;

use App\Models\SocialAccount;
use App\Models\User;
use App\Support\Google\GoogleSignIn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class GoogleSignInTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.google' => ['client_id' => 'our-app', 'client_secret' => 'secret']]);
        Http::preventStrayRequests();
    }

    public function test_the_button_and_route_are_off_until_configured(): void
    {
        $this->get('/login')->assertSee('/auth/google');

        config(['services.google.client_secret' => null]);
        $this->get('/login')->assertDontSee('/auth/google');
        $this->get('/auth/google')->assertNotFound();
        $this->get('/auth/google/callback')->assertNotFound();
    }

    public function test_a_new_parent_joins_with_google(): void
    {
        $this->signIn()->assertRedirect('/parent');

        $user = User::sole();
        $this->assertAuthenticatedAs($user);
        $this->assertTrue($user->isParent());
        $this->assertTrue($user->hasVerifiedEmail());
        $this->assertSame('ma@gmail.com', $user->email);
        $this->assertNull($user->password);
        $this->assertNull($user->name);
        $this->assertSame('google-1', SocialAccount::sole()->provider_user_id);

        // No password means the password form never lets anyone in.
        $this->post('/parent/logout');
        $this->post('/login', ['email' => 'ma@gmail.com', 'password' => 'anything'])->assertSessionHasErrors('email');
        $this->assertGuest();

        // Next time: the same account, even if the address at Google changed.
        $this->signIn(['email' => 'new@gmail.com'])->assertRedirect('/parent');
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_only_the_email_is_asked_for_and_pkce_is_used(): void
    {
        parse_str((string) parse_url((string) $this->get('/auth/google')->headers->get('Location'), PHP_URL_QUERY), $query);
        $attempt = session('google_sign_in');

        $this->assertSame('openid email', $query['scope']);
        $this->assertSame('S256', $query['code_challenge_method']);
        $this->assertSame(config('app.url').'/auth/google/callback', $query['redirect_uri']);
        $this->assertSame($attempt['state'], $query['state']);
        $this->assertStringNotContainsString($attempt['verifier'], implode(' ', $query));

        $this->signIn();
        Http::assertSent(fn (Request $request): bool => $request->url() === GoogleSignIn::TOKEN_URL && strlen($request['code_verifier']) === 64);
    }

    #[DataProvider('badClaims')]
    public function test_a_wrong_answer_from_google_is_refused(array $claims): void
    {
        $this->signIn($claims)->assertRedirect('/login')->assertSessionHasErrors('google');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    /**
     * @return array<string, array{array<string, mixed>}>
     */
    public static function badClaims(): array
    {
        return [
            'another app' => [['aud' => 'other-app']],
            'another issuer' => [['iss' => 'https://evil.example']],
            'expired' => [['exp' => 1]],
            'another nonce' => [['nonce' => 'other']],
            'no id' => [['sub' => null]],
            'unverified address' => [['email_verified' => false]],
        ];
    }

    public function test_the_state_must_match_and_works_once(): void
    {
        $this->get('/auth/google');
        $state = session('google_sign_in')['state'];

        $this->get('/auth/google/callback?code=c&state=wrong')->assertSessionHasErrors('google');
        $this->get("/auth/google/callback?code=c&state={$state}")->assertSessionHasErrors('google');
        $this->get('/auth/google/callback?error=access_denied')->assertRedirect('/login');
        $this->assertGuest();
        Http::assertNothingSent();
    }

    public function test_a_refused_code_is_handled(): void
    {
        Http::fake([GoogleSignIn::TOKEN_URL => Http::response(['error' => 'invalid_grant'], 400)]);
        $this->get('/auth/google');

        $this->get('/auth/google/callback?code=c&state='.session('google_sign_in')['state'])->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_staff_cannot_sign_in_with_google(): void
    {
        $staff = User::factory()->admin()->create(['email' => 'Ma@gmail.com']);

        $this->signIn()->assertRedirect('/login');
        $this->assertGuest();
        $this->assertDatabaseCount('social_accounts', 0);

        // Not even if a link exists, for example from before they were staff.
        $staff->socialAccounts()->create(['provider' => 'google', 'provider_user_id' => 'google-1']);
        $this->signIn()->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_a_confirmed_parent_is_linked_and_keeps_the_password(): void
    {
        $parent = User::factory()->create(['email' => 'ma@gmail.com']);

        $this->signIn()->assertRedirect('/parent');
        $this->assertAuthenticatedAs($parent);
        $this->assertNotNull($parent->fresh()?->password);
    }

    public function test_a_password_set_before_the_address_was_proven_stops_working(): void
    {
        $user = User::factory()->unverified()->create(['email' => 'ma@gmail.com']);
        DB::table('sessions')->insert(['id' => 'stranger', 'user_id' => $user->id, 'payload' => '', 'last_activity' => now()->getTimestamp()]);

        $this->signIn()->assertRedirect('/parent');

        $this->assertNull($user->fresh()?->password);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->assertDatabaseMissing('sessions', ['id' => 'stranger']);
    }

    public function test_an_address_outside_google_cannot_open_an_existing_account(): void
    {
        User::factory()->create(['email' => 'ma@example.test']);

        $this->signIn(['email' => 'ma@example.test'])->assertRedirect('/login');
        $this->assertGuest();

        $this->signIn(['email' => 'ma@example.test', 'hd' => 'example.test'])->assertRedirect('/parent');
    }

    public function test_a_second_google_account_cannot_take_over_a_linked_one(): void
    {
        $this->signIn();
        $this->post('/parent/logout');

        $this->signIn(['sub' => 'google-2'])->assertRedirect('/login');
        $this->assertGuest();
    }

    /**
     * @param  array<string, mixed>  $claims
     */
    private function signIn(array $claims = []): TestResponse
    {
        $this->get('/auth/google');
        $attempt = session('google_sign_in');

        $payload = json_encode([...[
            'iss' => 'https://accounts.google.com', 'aud' => 'our-app', 'exp' => now()->addHour()->getTimestamp(),
            'nonce' => $attempt['nonce'], 'sub' => 'google-1', 'email' => 'Ma@gmail.com', 'email_verified' => true,
        ], ...$claims]);
        $token = 'h.'.rtrim(strtr(base64_encode((string) $payload), '+/', '-_'), '=').'.s';
        Http::swap(new Factory);
        Http::preventStrayRequests();
        Http::fake([GoogleSignIn::TOKEN_URL => Http::response(['id_token' => $token])]);

        return $this->get('/auth/google/callback?code=c&state='.$attempt['state']);
    }
}

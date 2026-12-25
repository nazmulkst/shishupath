<?php

namespace Tests\Feature\Parents;

use App\Models\AuditLog;
use App\Models\ChildProfile;
use App\Models\User;
use App\Notifications\ResetParentPassword;
use App\Notifications\VerifyParentEmail;
use App\Support\FreshSignIn;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ParentSignInTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    private const NEW = ['password' => 'a-new-password', 'password_confirmation' => 'a-new-password'];

    public function test_a_parent_registers_and_confirms_the_address(): void
    {
        Notification::fake();

        $this->post('/register', ['email' => ' Ma@Example.test ', 'role' => 'admin', 'email_verified_at' => now(), ...self::NEW])
            ->assertRedirect('/parent/verify-email');

        $user = User::sole();
        $this->assertSame('ma@example.test', $user->email);
        $this->assertNull($user->role);
        $this->assertNull($user->name);
        $this->assertFalse($user->hasVerifiedEmail());
        $this->assertTrue(Hash::check('a-new-password', (string) $user->password));
        $this->assertAuthenticatedAs($user);
        Notification::assertSentToTimes($user, VerifyParentEmail::class, 1);

        // Nothing but confirming (or deleting) works until then.
        foreach (['/parent', '/parent/consent', '/parent/children/create'] as $url) {
            $this->get($url)->assertRedirect('/parent/verify-email');
        }
        $this->post('/parent/children', $this->childInput())->assertRedirect('/parent/verify-email');
        $this->get('/parent/verify-email')->assertOk()->assertSee('ma@example.test');

        $this->get(VerifyParentEmail::url($user))->assertRedirect('/parent');
        $this->assertTrue($user->fresh()?->hasVerifiedEmail());
        $this->get('/parent')->assertOk();
    }

    public function test_a_verification_link_works_only_for_its_own_signed_in_parent(): void
    {
        $user = User::factory()->unverified()->create();
        $other = User::factory()->unverified()->create();
        $url = VerifyParentEmail::url($user);

        $this->get($url)->assertRedirect('/login');
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->actingAs($user)->get($url.'0')->assertForbidden();
        $this->travel(25)->hours();
        $this->get($url)->assertForbidden();

        $this->assertFalse($user->fresh()?->hasVerifiedEmail());
        $this->assertFalse($other->fresh()?->hasVerifiedEmail());
    }

    #[DataProvider('badRegistrations')]
    public function test_bad_registrations_are_refused(array $input, string $field): void
    {
        User::factory()->create(['email' => 'taken@example.test']);

        $this->post('/register', ['email' => 'ma@example.test', ...self::NEW, ...$input])->assertSessionHasErrors($field);
        $this->assertGuest();
        $this->assertDatabaseCount('users', 1);
    }

    /**
     * @return array<string, array{array<string, mixed>, string}>
     */
    public static function badRegistrations(): array
    {
        return [
            'taken, other capitals' => [['email' => 'TAKEN@example.test'], 'email'],
            'not an email' => [['email' => 'ma'], 'email'],
            'list as email' => [['email' => ['ma@example.test']], 'email'],
            'short password' => [['password' => 'short', 'password_confirmation' => 'short'], 'password'],
            'passwords differ' => [['password_confirmation' => 'something-else'], 'password'],
        ];
    }

    public function test_a_parent_signs_in_and_out(): void
    {
        $parent = User::factory()->create(['email' => 'ma@example.test']);

        $this->post('/login', ['email' => 'MA@example.test', 'password' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/login', ['email' => 'MA@example.test', 'password' => 'password'])->assertRedirect('/parent');
        $this->assertAuthenticatedAs($parent);
        $this->get('/login')->assertRedirect('/parent');
        $this->post('/parent/logout')->assertRedirect('/');
        $this->assertGuest();
    }

    #[DataProvider('staffRoles')]
    public function test_staff_cannot_skip_the_authenticator_through_the_parents_pages(string $role): void
    {
        Notification::fake();
        $staff = User::factory()->{$role}()->create();
        $hash = $staff->password;

        $this->post('/login', ['email' => $staff->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => __('parents.login.failed')]);
        $this->assertGuest();

        $this->post('/forgot-password', ['email' => $staff->email])->assertSessionHas('status', __('parents.forgot.sent'));
        Notification::assertNothingSent();

        $token = Password::createToken($staff);
        $this->post('/reset-password', ['token' => $token, 'email' => $staff->email, ...self::NEW])->assertSessionHasErrors('email');
        $this->assertSame($hash, $staff->fresh()?->password);
    }

    public function test_a_parent_cannot_open_the_admin_panel(): void
    {
        foreach (['/admin', '/admin/staff', '/admin/lessons', '/admin/audit-logs'] as $url) {
            $this->actingAs($this->parentWithConsent())->get($url)->assertForbidden();
        }
    }

    public function test_password_guessing_is_slowed_down(): void
    {
        $parent = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', ['email' => $parent->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        $this->post('/login', ['email' => $parent->email, 'password' => 'password'])->assertSessionHasErrors('limit');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/login', ['email' => $parent->email, 'password' => 'password'])->assertRedirect('/parent');
    }

    public function test_guessing_one_password_from_many_addresses_is_stopped(): void
    {
        $parent = User::factory()->create();

        for ($i = 0; $i < 30; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.'.intdiv($i, 4).'.'.$i])
                ->post('/login', ['email' => $parent->email, 'password' => 'wrong'])->assertSessionHasErrors('email');
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.9.9.9'])
            ->post('/login', ['email' => $parent->email, 'password' => 'password'])->assertSessionHasErrors('limit');
        $this->assertGuest();
    }

    public function test_a_forgotten_password_is_replaced_and_other_devices_are_signed_out(): void
    {
        Notification::fake();
        $parent = User::factory()->unverified()->create();
        DB::table('sessions')->insert(['id' => 'old-phone', 'user_id' => $parent->id, 'payload' => '', 'last_activity' => now()->getTimestamp()]);
        $remember = $parent->remember_token;

        $this->post('/forgot-password', ['email' => $parent->email])->assertSessionHas('status', __('parents.forgot.sent'));

        $token = null;
        Notification::assertSentTo($parent, function (ResetParentPassword $mail) use (&$token): bool {
            $token = $mail->token;

            return true;
        });
        $input = ['token' => $token, 'email' => $parent->email, ...self::NEW];
        $this->get("/reset-password/{$token}")->assertOk()->assertDontSee($parent->email);
        $this->post('/reset-password', [...$input, 'token' => 'wrong'])->assertSessionHasErrors('email');
        $this->post('/reset-password', $input)->assertRedirect('/login');

        $parent->refresh();
        $this->assertTrue(Hash::check('a-new-password', (string) $parent->password));
        $this->assertTrue($parent->hasVerifiedEmail());
        $this->assertNotSame($remember, $parent->remember_token);
        $this->assertDatabaseMissing('sessions', ['id' => 'old-phone']);
        // The link works once.
        $this->post('/reset-password', $input)->assertSessionHasErrors('email');
    }

    public function test_the_answer_does_not_reveal_whether_an_account_exists(): void
    {
        $this->post('/forgot-password', ['email' => 'nobody@example.test'])->assertSessionHas('status', __('parents.forgot.sent'));
    }

    public function test_mail_links_use_our_own_address_and_carry_no_email(): void
    {
        config(['app.url' => 'https://app.example.test']);
        $parent = User::factory()->create(['email' => 'ma@example.test']);

        foreach ([new VerifyParentEmail, new ResetParentPassword('token123')] as $notification) {
            $mail = $notification->toMail($parent);
            $url = $mail->viewData['url'];

            $this->assertStringStartsWith('https://app.example.test/', $url);
            $this->assertStringNotContainsString('ma@', urldecode($url));
            $this->assertStringNotContainsString(sha1($parent->email), $url);
            $this->assertStringContainsString(e($url), (string) $mail->render());
        }
    }

    public function test_deleting_the_account_removes_everything(): void
    {
        $parent = $this->parentWithConsent();
        $parent->socialAccounts()->create(['provider' => 'google', 'provider_user_id' => '1']);
        ChildProfile::factory()->for($parent)->create();
        $kept = ChildProfile::factory()->for($this->parentWithConsent())->create();
        Password::createToken($parent);
        $this->actingAs($parent);

        $this->get('/parent/delete')->assertOk();
        $this->delete('/parent', ['confirm' => '1', 'password' => 'wrong'])->assertSessionHasErrors('password');
        $this->delete('/parent', ['password' => 'password'])->assertSessionHasErrors('confirm');
        $this->assertModelExists($parent);

        $this->delete('/parent', ['confirm' => '1', 'password' => 'password'])->assertRedirect('/login');
        $this->assertGuest();
        $this->assertModelMissing($parent);
        $this->assertSame([$kept->id], ChildProfile::pluck('id')->all());
        $this->assertDatabaseCount('consents', 1);
        $this->assertDatabaseCount('social_accounts', 0);
        $this->assertDatabaseCount('password_reset_tokens', 0);
    }

    public function test_an_unconfirmed_or_google_only_parent_can_delete_the_account(): void
    {
        $parent = User::factory()->unverified()->create(['password' => null]);

        $this->actingAs($parent)->withSession([FreshSignIn::KEY => now()->getTimestamp()])
            ->delete('/parent', ['confirm' => '1'])->assertRedirect('/login');
        $this->assertModelMissing($parent);
    }

    public function test_without_a_password_deleting_needs_a_recent_sign_in(): void
    {
        $parent = User::factory()->create(['password' => null]);

        // A phone left signed in, or brought back by "remember me".
        $this->actingAs($parent)->withSession([FreshSignIn::KEY => now()->subMinutes(FreshSignIn::MINUTES + 1)->getTimestamp()])
            ->get('/parent/delete')->assertRedirect('/login')->assertSessionHas('status', __('parents.sign_in_again'));
        $this->assertGuest();

        $this->actingAs($parent)->delete('/parent', ['confirm' => '1'])->assertRedirect('/login');
        $this->assertGuest();
        $this->assertModelExists($parent);
        $this->assertSame(route('parent.delete'), session('url.intended'));
    }

    public function test_a_real_sign_in_counts_as_recent(): void
    {
        $parent = User::factory()->create(['password' => 'a-good-password']);

        $this->post('/login', ['email' => $parent->email, 'password' => 'a-good-password']);

        $this->assertAuthenticatedAs($parent);
        $this->assertGreaterThanOrEqual(now()->subMinute()->getTimestamp(), session(FreshSignIn::KEY));
    }

    public function test_parents_are_not_in_the_staff_audit_log(): void
    {
        $parent = User::factory()->create();
        $parent->update(['email' => 'new@example.test']);
        $parent->delete();

        $this->assertSame(0, AuditLog::count());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function staffRoles(): array
    {
        return ['editor' => ['editor'], 'reviewer' => ['reviewer'], 'admin' => ['admin']];
    }
}

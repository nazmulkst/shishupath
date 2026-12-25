<?php

namespace Tests\Feature\Parents;

use App\Models\Consent;
use App\Models\PhoneCode;
use App\Models\User;
use App\Support\BanglaDigits;
use App\Support\FreshSignIn;
use App\Support\Phone\PhoneCodes;
use App\Support\Phone\PhoneNumber;
use App\Support\Sms\ArraySms;
use App\Support\Sms\LogSms;
use App\Support\Sms\SmsFailed;
use App\Support\Sms\SmsSender;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PhoneSignInTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    private const PHONE = '+8801712345678';

    private ArraySms $sms;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sms = new ArraySms;
        $this->app->instance(SmsSender::class, $this->sms);
    }

    public function test_the_first_right_code_opens_an_account(): void
    {
        $this->post('/phone', ['phone' => '০১৭১২-৩৪৫৬৭৮'])->assertRedirect('/phone/code');
        $this->assertCount(1, $this->sms->sent);
        $this->assertSame(self::PHONE, $this->sms->sent[0]['to']);
        $this->assertDatabaseCount('users', 0);

        $this->get('/phone/code')->assertOk()->assertSee('০১৭১২৩৪৫৬৭৮');

        $this->post('/phone/code', ['code' => $this->lastCode(), 'role' => 'admin'])->assertRedirect('/parent');

        $user = User::sole();
        $this->assertSame(self::PHONE, $user->phone);
        $this->assertNull($user->email);
        $this->assertNull($user->password);
        $this->assertNull($user->role);
        $this->assertNotNull($user->phone_verified_at);
        $this->assertAuthenticatedAs($user);

        // A proven number counts as a confirmed account.
        $this->get('/parent')->assertOk()->assertSee('০১৭১২৩৪৫৬৭৮');
        $this->get('/parent/verify-email')->assertRedirect('/parent');
        $this->post('/parent/verify-email')->assertRedirect();
        $user->consents()->create(['version' => Consent::CURRENT_VERSION, 'given_at' => now()]);
        $this->post('/parent/children', $this->childInput())->assertRedirect('/parent');
        $this->assertSame(1, $user->childProfiles()->count());
    }

    public function test_a_code_signs_an_existing_parent_in(): void
    {
        $parent = User::factory()->create(['email' => null, 'phone' => self::PHONE, 'phone_verified_at' => now()]);

        $this->post('/phone', ['phone' => '+880 1712 345678']);
        $this->post('/phone/code', ['code' => $this->bangla($this->lastCode())])->assertRedirect('/parent');

        $this->assertAuthenticatedAs($parent);
        $this->assertDatabaseCount('users', 1);
    }

    public function test_staff_cant_sign_in_with_a_code(): void
    {
        User::factory()->admin()->create(['phone' => self::PHONE]);

        $this->post('/phone', ['phone' => '01712345678']);
        $this->post('/phone/code', ['code' => $this->lastCode()])->assertSessionHasErrors('code');

        $this->assertGuest();
    }

    #[DataProvider('foreignNumbers')]
    public function test_only_bangladeshi_mobile_numbers_get_codes(string $phone): void
    {
        $this->post('/phone', ['phone' => $phone])->assertSessionHasErrors('phone');

        $this->assertSame([], $this->sms->sent);
        $this->assertDatabaseCount('phone_codes', 0);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function foreignNumbers(): array
    {
        return [
            'abroad' => ['+447700900123'],
            'landline' => ['029876543'],
            'too short' => ['0171234567'],
            'not a mobile prefix' => ['01212345678'],
            'letters' => ['01712abc678'],
        ];
    }

    public function test_a_wrong_code_is_refused_and_five_tries_end_the_code(): void
    {
        $this->post('/phone', ['phone' => '01712345678']);
        $code = $this->lastCode();
        $wrong = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < PhoneCodes::MAX_TRIES; $i++) {
            $this->post('/phone/code', ['code' => $wrong])->assertSessionHasErrors('code');
        }

        // Even the right code no longer works.
        $this->post('/phone/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_a_code_works_once_and_for_ten_minutes(): void
    {
        $this->post('/phone', ['phone' => '01712345678']);
        $code = $this->lastCode();

        $this->travel(PhoneCodes::LIFETIME_MINUTES)->minutes();
        $this->travel(1)->seconds();
        $this->post('/phone/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();

        $this->post('/phone', ['phone' => '01712345678']);
        $code = $this->lastCode();
        $this->post('/phone/code', ['code' => $code])->assertRedirect('/parent');

        $this->post('/parent/logout');
        $this->withSession(['phone_sign_in' => self::PHONE])->post('/phone/code', ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_only_the_newest_code_works(): void
    {
        $this->post('/phone', ['phone' => '01712345678']);
        $old = $this->lastCode();
        $this->travel(PhoneCodes::RESEND_SECONDS + 1)->seconds();
        $this->post('/phone', ['phone' => '01712345678']);

        if ($old !== $this->lastCode()) {
            $this->post('/phone/code', ['code' => $old])->assertSessionHasErrors('code');
        }
        $this->post('/phone/code', ['code' => $this->lastCode()])->assertRedirect('/parent');
    }

    public function test_a_number_gets_one_code_a_minute_and_five_a_day(): void
    {
        $this->post('/phone', ['phone' => '01712345678'])->assertRedirect('/phone/code');
        $this->post('/phone', ['phone' => '01712345678'])->assertRedirect('/phone/code')->assertSessionHas('status', __('parents.phone_code.wait'));
        $this->assertCount(1, $this->sms->sent);

        for ($i = 1; $i < PhoneCodes::PER_NUMBER_PER_DAY; $i++) {
            $this->travel(PhoneCodes::RESEND_SECONDS + 1)->seconds();
            $this->post('/phone', ['phone' => '01712345678'])->assertSessionHas('status', __('parents.phone_code.sent'));
        }
        $this->assertCount(PhoneCodes::PER_NUMBER_PER_DAY, $this->sms->sent);

        $this->travel(1)->hours();
        $this->post('/phone', ['phone' => '01712345678'])->assertSessionHasErrors('limit');
        $this->assertCount(PhoneCodes::PER_NUMBER_PER_DAY, $this->sms->sent);

        // Another number is not affected, and the limit ends after a day.
        $this->post('/phone', ['phone' => '01812345678'])->assertSessionHasNoErrors();
        $this->travel(1)->days();
        $this->post('/phone', ['phone' => '01712345678'])->assertSessionHasNoErrors();
        $this->assertCount(PhoneCodes::PER_NUMBER_PER_DAY + 2, $this->sms->sent);
    }

    public function test_the_site_stops_sending_at_its_daily_limit(): void
    {
        config(['services.sms.daily_limit' => 3]);
        Log::spy();

        foreach (['01711111111', '01722222222', '01733333333'] as $phone) {
            $this->post('/phone', ['phone' => $phone])->assertSessionHasNoErrors();
        }
        $this->post('/phone', ['phone' => '01744444444'])->assertSessionHasErrors('limit');

        $this->assertCount(3, $this->sms->sent);
        // A warning at half the budget, then one when it stops; never a number.
        Log::shouldHaveReceived('warning')->twice()->withArgs(fn (string $message, array $context = []): bool => ! preg_match('/01[37]\d/', $message.json_encode($context)));
        Log::shouldHaveReceived('warning')->with('Half of the daily limit of SMS codes is used.')->once();
    }

    public function test_one_address_can_ask_for_few_codes(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/phone', ['phone' => '0171111111'.$i])->assertSessionHasNoErrors();
        }

        $this->post('/phone', ['phone' => '01711111119'])->assertSessionHasErrors('limit');
        $this->assertCount(5, $this->sms->sent);
    }

    public function test_one_address_cannot_use_up_the_daily_budget(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post('/phone', ['phone' => '017111111'.str_pad((string) $i, 2, '0', STR_PAD_LEFT)])->assertSessionHasNoErrors();
            $this->travel(13)->minutes();
        }

        $this->post('/phone', ['phone' => '01811111111'])->assertSessionHasErrors('limit');
        $this->assertCount(20, $this->sms->sent);

        // Another address still gets codes.
        $this->withServerVariables(['REMOTE_ADDR' => '10.1.2.3'])->post('/phone', ['phone' => '01811111111'])->assertSessionHasNoErrors();
    }

    public function test_the_log_driver_never_runs_on_a_server(): void
    {
        $this->app['env'] = 'staging';

        try {
            $this->expectException(SmsFailed::class);
            (new LogSms)->send(self::PHONE, 'code');
        } finally {
            $this->app['env'] = 'testing';
        }
    }

    public function test_guessing_codes_quickly_is_stopped(): void
    {
        $this->post('/phone', ['phone' => '01712345678']);

        for ($i = 0; $i < 30; $i++) {
            $this->post('/phone/code', ['code' => 'abc']);
        }

        $this->post('/phone/code', ['code' => $this->lastCode()])->assertSessionHasErrors('limit');
        $this->assertGuest();
    }

    public function test_numbers_and_codes_are_stored_only_as_keyed_hashes(): void
    {
        $this->post('/phone', ['phone' => '01712345678']);
        $code = $this->lastCode();

        $row = json_encode(PhoneCode::sole()->getAttributes());
        $this->assertStringNotContainsString('1712345678', (string) $row);
        $this->assertStringNotContainsString($code, (string) $row);
        $this->assertSame(PhoneNumber::hash(self::PHONE), PhoneCode::sole()->getAttribute('phone_hash'));
    }

    public function test_old_codes_are_deleted(): void
    {
        $this->post('/phone', ['phone' => '01712345678']);
        $this->travel(3)->days();
        $this->post('/phone', ['phone' => '01812345678']);

        $this->assertSame(1, PhoneCode::query()->count());
    }

    public function test_the_code_page_needs_a_number_first(): void
    {
        $this->get('/phone/code')->assertRedirect('/phone');
        $this->post('/phone/code', ['code' => '123456'])->assertRedirect('/phone');
    }

    public function test_phone_sign_in_is_hidden_until_sms_is_set_up(): void
    {
        config(['services.sms.driver' => null]);

        $this->get('/phone')->assertNotFound();
        $this->post('/phone', ['phone' => '01712345678'])->assertNotFound();
        $this->get('/login')->assertOk()->assertDontSee('/phone');

        config(['services.sms.driver' => 'array']);
        $this->get('/login')->assertSee(route('phone.create'))->assertSee(route('login.phone'));
    }

    public function test_a_failed_sms_is_logged_without_the_number(): void
    {
        $this->app->instance(SmsSender::class, new class implements SmsSender
        {
            public function send(string $to, string $text): void
            {
                throw new SmsFailed('refused for '.$to);
            }
        });
        Log::spy();

        $this->post('/phone', ['phone' => '01712345678'])->assertRedirect('/phone/code');

        Log::shouldHaveReceived('error')->once()->withArgs(fn (string $message, array $context = []): bool => ! str_contains($message.json_encode($context), '1712345678'));
    }

    public function test_a_parent_signs_in_with_number_and_password(): void
    {
        $parent = User::factory()->create(['email' => null, 'phone' => self::PHONE, 'phone_verified_at' => now(), 'password' => 'a-good-password']);

        $this->post('/login/phone', ['phone' => '01712345678', 'password' => 'wrong-password'])->assertSessionHasErrors('phone');
        $this->assertGuest();

        $this->post('/login/phone', ['phone' => '০১৭১২৩৪৫৬৭৮', 'password' => 'a-good-password'])->assertRedirect('/parent');
        $this->assertAuthenticatedAs($parent);
    }

    public function test_number_and_password_refuse_staff_and_unknown_numbers_alike(): void
    {
        User::factory()->admin()->create(['phone' => self::PHONE, 'password' => 'a-good-password']);

        $staff = $this->post('/login/phone', ['phone' => '01712345678', 'password' => 'a-good-password']);
        $unknown = $this->post('/login/phone', ['phone' => '01812345678', 'password' => 'a-good-password']);

        $this->assertGuest();
        $staff->assertSessionHasErrors(['phone' => __('parents.phone_login.failed')]);
        $unknown->assertSessionHasErrors(['phone' => __('parents.phone_login.failed')]);
    }

    public function test_password_guessing_on_one_number_is_stopped(): void
    {
        User::factory()->create(['email' => null, 'phone' => self::PHONE, 'password' => 'a-good-password']);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login/phone', ['phone' => '01712345678', 'password' => 'wrong-'.$i]);
        }

        $this->post('/login/phone', ['phone' => '01712345678', 'password' => 'a-good-password'])->assertSessionHasErrors('limit');
        $this->assertGuest();
    }

    public function test_after_a_code_a_parent_sets_a_password_without_the_old_one(): void
    {
        User::factory()->create(['email' => null, 'phone' => self::PHONE, 'phone_verified_at' => now(), 'password' => 'forgotten-password']);

        $this->post('/phone', ['phone' => '01712345678']);
        $this->post('/phone/code', ['code' => $this->lastCode()]);

        $this->get('/parent')->assertSee(route('parent.password'));
        $this->get('/parent/password')->assertOk()->assertDontSee('current_password');
        $this->put('/parent/password', ['password' => 'a-new-password', 'password_confirmation' => 'a-new-password'])
            ->assertRedirect('/parent');

        $this->assertTrue(Hash::check('a-new-password', (string) User::sole()->password));

        // The code counts once: the next change needs the password.
        $this->get('/parent/password')->assertSee('current_password');
    }

    public function test_changing_a_password_later_needs_the_old_one(): void
    {
        $parent = User::factory()->create(['email' => null, 'phone' => self::PHONE, 'phone_verified_at' => now(), 'password' => 'old-good-password']);

        $this->actingAs($parent)->put('/parent/password', ['password' => 'a-new-password', 'password_confirmation' => 'a-new-password'])
            ->assertSessionHasErrors('current_password');
        $this->put('/parent/password', ['current_password' => 'old-good-password', 'password' => 'a-new-password', 'password_confirmation' => 'a-new-password'])
            ->assertRedirect('/parent');

        $this->assertTrue(Hash::check('a-new-password', (string) $parent->fresh()?->password));
    }

    public function test_without_a_password_setting_one_needs_a_recent_sign_in(): void
    {
        $parent = User::factory()->create(['email' => null, 'phone' => self::PHONE, 'phone_verified_at' => now(), 'password' => null]);

        $this->actingAs($parent)->put('/parent/password', ['password' => 'a-new-password', 'password_confirmation' => 'a-new-password'])
            ->assertRedirect('/login');

        $this->assertGuest();
        $this->assertNull($parent->fresh()?->password);
    }

    public function test_a_parent_without_a_password_sets_one_freely(): void
    {
        $parent = User::factory()->create(['email' => null, 'phone' => self::PHONE, 'phone_verified_at' => now(), 'password' => null]);

        $this->actingAs($parent)->withSession([FreshSignIn::KEY => now()->getTimestamp()])->put('/parent/password', ['password' => 'a-new-password', 'password_confirmation' => 'a-new-password'])
            ->assertRedirect('/parent');

        $this->assertTrue(Hash::check('a-new-password', (string) $parent->fresh()?->password));
    }

    public function test_the_password_page_is_for_signed_in_parents_only(): void
    {
        $this->get('/parent/password')->assertRedirect('/login');
        $this->put('/parent/password', ['password' => 'a-new-password', 'password_confirmation' => 'a-new-password'])->assertRedirect('/login');

        $staff = User::factory()->admin()->create();
        $this->actingAs($staff)->get('/parent/password')->assertRedirect();
        $this->put('/parent/password', ['password' => 'a-new-password', 'password_confirmation' => 'a-new-password'])->assertRedirect();
        $this->assertFalse(Hash::check('a-new-password', (string) $staff->fresh()?->password));
    }

    public function test_deleting_a_phone_account_deletes_its_codes(): void
    {
        $this->post('/phone', ['phone' => '01712345678']);
        $this->post('/phone/code', ['code' => $this->lastCode()]);

        $this->delete('/parent', ['confirm' => '1'])->assertRedirect('/login');

        $this->assertDatabaseCount('users', 0);
        $this->assertDatabaseCount('phone_codes', 0);
    }

    public function test_a_signed_in_parent_cant_open_the_phone_pages(): void
    {
        $this->actingAs(User::factory()->create())->get('/phone')->assertRedirect('/parent');
        $this->post('/phone', ['phone' => '01712345678'])->assertRedirect('/parent');
        $this->assertSame([], $this->sms->sent);
    }

    public function test_every_account_has_an_email_address_or_a_number(): void
    {
        $this->expectException(QueryException::class);

        User::factory()->create(['email' => null, 'phone' => null]);
    }

    private function lastCode(): string
    {
        $text = end($this->sms->sent)['text'] ?? '';
        preg_match('/\d{6}/', $text, $match);

        return $match[0] ?? '';
    }

    private function bangla(string $code): string
    {
        return BanglaDigits::convert($code);
    }
}

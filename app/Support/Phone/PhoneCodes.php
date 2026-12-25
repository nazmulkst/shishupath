<?php

namespace App\Support\Phone;

use App\Models\PhoneCode;
use App\Support\BanglaDigits;
use App\Support\Sms\SmsSender;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use SensitiveParameter;
use Throwable;

use function Illuminate\Support\defer;

/**
 * SMS sign-in codes, and the limits that keep them from being abused.
 * Every SMS costs money, and a code can be guessed, so:
 *
 * - only Bangladeshi mobile numbers (PhoneNumber::normalize);
 * - one code a minute and five a day for each number;
 * - a daily limit for the whole site (SMS_DAILY_LIMIT);
 * - a code works for ten minutes, once, and dies after five wrong tries;
 * - only the newest code of a number works.
 *
 * Limits on each internet address are on the routes (AppServiceProvider).
 */
class PhoneCodes
{
    public const LIFETIME_MINUTES = 10;

    public const RESEND_SECONDS = 60;

    public const PER_NUMBER_PER_DAY = 5;

    public const MAX_TRIES = 5;

    public function __construct(private SmsSender $sms) {}

    /**
     * Sends a new code, or says why not.
     */
    public function send(string $phone): ?CodeRefusal
    {
        $hash = PhoneNumber::hash($phone);
        $code = str_pad((string) random_int(0, 999_999), 6, '0', STR_PAD_LEFT);

        $refusal = DB::transaction(function () use ($hash, $code): ?CodeRefusal {
            // One send at a time for the whole site, so requests that arrive
            // together can't pass the number or daily limits twice.
            DB::select('select pg_advisory_xact_lock(hashtext(?))', ['phone_codes']);

            PhoneCode::query()->where('sent_at', '<', now()->subDays(2))->delete();

            $today = PhoneCode::query()->where('phone_hash', $hash)->where('sent_at', '>', now()->subDay());

            if ((clone $today)->where('sent_at', '>', now()->subSeconds(self::RESEND_SECONDS))->exists()) {
                return CodeRefusal::Wait;
            }

            if ($today->count() >= self::PER_NUMBER_PER_DAY) {
                return CodeRefusal::NumberLimit;
            }

            $sentToday = PhoneCode::query()->where('sent_at', '>', now()->subDay())->count();
            $limit = (int) config('services.sms.daily_limit');

            if ($sentToday === intdiv($limit, 2)) {
                Log::warning('Half of the daily limit of SMS codes is used.');
            }

            if ($sentToday >= $limit) {
                Log::warning('The daily limit of SMS codes was reached. Phone sign-in is paused until it resets.');

                return CodeRefusal::SiteLimit;
            }

            PhoneCode::query()->create([
                'phone_hash' => $hash,
                'code_hash' => self::codeHash($hash, $code),
                'sent_at' => now(),
                'expires_at' => now()->addMinutes(self::LIFETIME_MINUTES),
            ]);

            return null;
        });

        if ($refusal === null) {
            $this->deliver($phone, $code);
        }

        return $refusal;
    }

    /**
     * True once for the right code. Every try counts, right or wrong.
     */
    public function check(string $phone, #[SensitiveParameter] string $code): bool
    {
        $hash = PhoneNumber::hash($phone);
        $latest = PhoneCode::query()->where('phone_hash', $hash)->latest('id')->first();

        if ($latest === null || $latest->used_at !== null || $latest->expires_at->isPast()) {
            return false;
        }

        $counted = PhoneCode::query()->whereKey($latest->id)->whereNull('used_at')
            ->where('attempts', '<', self::MAX_TRIES)->increment('attempts');

        if ($counted !== 1 || ! hash_equals($latest->getAttribute('code_hash'), self::codeHash($hash, $code))) {
            return false;
        }

        // Only one of two requests at once can use it.
        return PhoneCode::query()->whereKey($latest->id)->whereNull('used_at')->update(['used_at' => now()]) === 1;
    }

    public static function forget(string $phone): void
    {
        PhoneCode::query()->where('phone_hash', PhoneNumber::hash($phone))->delete();
    }

    private static function codeHash(string $phoneHash, #[SensitiveParameter] string $code): string
    {
        return hash_hmac('sha256', $phoneHash.'|'.$code, (string) config('app.key'));
    }

    /**
     * After the page has been answered, so a slow provider never keeps a
     * parent waiting.
     */
    private function deliver(string $phone, #[SensitiveParameter] string $code): void
    {
        $sms = $this->sms;

        defer(function () use ($sms, $phone, $code): void {
            try {
                $sms->send($phone, __('parents.sms.code', ['code' => $code, 'minutes' => BanglaDigits::convert(self::LIFETIME_MINUTES)]));
            } catch (Throwable $e) {
                // Not the message: providers repeat the number in it.
                Log::error('A sign-in SMS could not be sent.', ['exception' => $e::class, 'code' => $e->getCode()]);
            }
        });
    }
}

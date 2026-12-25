<?php

namespace App\Http\Controllers\Parents;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\BanglaDigits;
use App\Support\Phone\CodeRefusal;
use App\Support\Phone\PhoneCodes;
use App\Support\Phone\PhoneNumber;
use App\Support\Sms\Sms;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Sign in, or open an account, with a code sent by SMS. The first right
 * code creates the account, so nobody can hold a number that isn't theirs,
 * and the page looks the same whether or not the number has an account.
 */
class PhoneCodeController extends Controller
{
    private const SESSION = 'phone_sign_in';

    public function create(): View
    {
        abort_unless(Sms::isConfigured(), 404);

        return view('parents.phone');
    }

    public function store(Request $request, PhoneCodes $codes): RedirectResponse
    {
        abort_unless(Sms::isConfigured(), 404);

        $phone = $this->phone($request);
        $refusal = $codes->send($phone);

        if ($refusal === CodeRefusal::NumberLimit || $refusal === CodeRefusal::SiteLimit) {
            throw ValidationException::withMessages(['limit' => __('parents.phone_code.'.$refusal->value)]);
        }

        $request->session()->put(self::SESSION, $phone);

        return redirect()->route('phone.code')->with('status', __($refusal === CodeRefusal::Wait ? 'parents.phone_code.wait' : 'parents.phone_code.sent'));
    }

    public function edit(Request $request): View|RedirectResponse
    {
        $phone = $request->session()->get(self::SESSION);

        if (! is_string($phone)) {
            return redirect()->route('phone.create');
        }

        return view('parents.phone-code', ['phone' => $phone, 'shown' => PhoneNumber::display($phone)]);
    }

    public function verify(Request $request, PhoneCodes $codes): RedirectResponse
    {
        $phone = $request->session()->get(self::SESSION);

        if (! is_string($phone)) {
            return redirect()->route('phone.create');
        }

        $code = preg_replace('/\s/u', '', BanglaDigits::toEnglish((string) $request->string('code')));

        if (! is_string($code) || preg_match('/^\d{6}$/', $code) !== 1 || ! $codes->check($phone, $code)) {
            throw ValidationException::withMessages(['code' => __('parents.phone_code.wrong')]);
        }

        $user = $this->parent($phone);

        if ($user === null) {
            throw ValidationException::withMessages(['code' => __('parents.phone_code.wrong')]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
        $request->session()->forget(self::SESSION);
        // For a few minutes the parent may set a password without the old one.
        $request->session()->put(PasswordController::CODE_AT, now()->getTimestamp());

        return redirect()->intended(route('parent.home'));
    }

    private function phone(Request $request): string
    {
        $phone = PhoneNumber::normalize($request->input('phone'));

        if ($phone === null) {
            throw ValidationException::withMessages(['phone' => __('parents.phone_code.invalid')]);
        }

        return $phone;
    }

    /**
     * The parent with this number, or a new one. Null for staff, who must
     * sign in at /admin.
     */
    private function parent(string $phone): ?User
    {
        try {
            return DB::transaction(function () use ($phone): ?User {
                $user = User::query()->where('phone', $phone)->lockForUpdate()->first();

                if ($user === null) {
                    // Role is never set here: a sign-up is always a parent.
                    $user = new User(['phone' => $phone]);
                }

                if (! $user->isParent()) {
                    return null;
                }

                $user->phone_verified_at ??= now();
                $user->save();

                return $user;
            });
        } catch (UniqueConstraintViolationException) {
            // The same number twice at once: the other request made it.
            return User::query()->where('phone', $phone)->whereNull('role')->first();
        }
    }
}

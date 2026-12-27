<?php

namespace App\Providers;

use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\LessonBlock;
use App\Models\LessonVersion;
use App\Models\MailSetting;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Support\FreshSignIn;
use App\Support\Mail\MailSettings;
use App\Support\MathText;
use App\Support\Phone\PhoneNumber;
use App\Support\Sms\Sms;
use App\Support\Sms\SmsSender;
use Illuminate\Auth\Events\Login;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Keep function arguments (emails, passwords) out of logged errors.
        ini_set('zend.exception_ignore_args', '1');

        $this->app->singleton(SmsSender::class, fn (): SmsSender => Sms::make());

        // The mail server saved in the admin panel, read only when mail is sent.
        $this->app->afterResolving('mail.manager', fn () => MailSettings::apply());
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([Chapter::class, Lesson::class, LessonBlock::class, LessonVersion::class, MailSetting::class, User::class] as $model) {
            $model::observe(AuditObserver::class);
        }

        // Lesson text with fractions drawn properly; escapes everything else.
        Blade::directive('math', fn (string $text): string => '<?php echo \\'.MathText::class."::html({$text}); ?>");
        // lang="en" on an element whose text is English only, such as an English unit's title.
        Blade::directive('langOf', fn (string $text): string => '<?php if ($__lang = \\'.MathText::class."::lang({$text})) echo ' lang=\"'.\$__lang.'\"'; ?>");

        Event::listen(Login::class, [FreshSignIn::class, 'record']);

        $this->limitParentForms();

        // Answers sent without the script (quiz, practice). Pages themselves are never limited.
        RateLimiter::for('public-answers', fn (Request $request): Limit => $request->isMethod('post')
            ? Limit::perMinute(60)->by('answers|'.$request->ip())
            : Limit::none());
    }

    /**
     * Stops password guessing and mail floods. Whole neighbourhoods share
     * one address on mobile internet, so the per-address limits are loose.
     */
    private function limitParentForms(): void
    {
        $tooMany = fn () => back()->withErrors(['limit' => __('parents.too_many')])->exceptInput('password', 'password_confirmation');

        // The email address or mobile number being tried, else the parent.
        $email = fn (Request $request): string => hash('sha256', match (true) {
            is_string($request->input('email')) => Str::lower(trim($request->input('email'))),
            $request->has('phone') => PhoneNumber::normalize($request->input('phone')) ?? 'bad-phone',
            default => (string) $request->user()?->getAuthIdentifier(),
        });

        RateLimiter::for('parent-login', fn (Request $request): array => [
            Limit::perMinute(5)->by('login|'.$email($request).'|'.$request->ip())->response($tooMany),
            Limit::perMinute(60)->by('login|'.$request->ip())->response($tooMany),
            // Guessing one parent's password from many addresses at once.
            Limit::perHour(30)->by('login-account|'.$email($request))->response($tooMany),
        ]);
        RateLimiter::for('parent-register', fn (Request $request): Limit => Limit::perMinute(20)->by($request->ip())->response($tooMany));
        RateLimiter::for('parent-mail', fn (Request $request): array => [
            Limit::perHour(6)->by('mail|'.$email($request))->response($tooMany),
            Limit::perMinute(20)->by('mail|'.$request->ip())->response($tooMany),
        ]);
        // SMS codes have their own limits per number and per day
        // (App\Support\Phone\PhoneCodes). These are per internet address.
        RateLimiter::for('parent-sms', fn (Request $request): array => [
            Limit::perMinute(5)->by('sms|'.$request->ip())->response($tooMany),
            Limit::perHour(30)->by('sms-hour|'.$request->ip())->response($tooMany),
            // One address must not use up the whole site's daily SMS budget.
            Limit::perDay(20)->by('sms-day|'.$request->ip())->response($tooMany),
        ]);
        // Each code also dies after five wrong tries.
        RateLimiter::for('parent-code', fn (Request $request): Limit => Limit::perMinute(30)->by('code|'.$request->ip())->response($tooMany));
        RateLimiter::for('parent-google', fn (Request $request): Limit => Limit::perMinute(30)->by($request->ip()));
        RateLimiter::for('parent-progress', fn (Request $request): Limit => Limit::perMinute(60)->by($request->user()?->getAuthIdentifier()));
        RateLimiter::for('parent-confirm', fn (Request $request): Limit => Limit::perMinute(5)->by($request->user()?->getAuthIdentifier())->response($tooMany));
    }
}

<?php

namespace App\Providers;

use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\LessonBlock;
use App\Models\LessonVersion;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Support\MathText;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        foreach ([Chapter::class, Lesson::class, LessonBlock::class, LessonVersion::class, User::class] as $model) {
            $model::observe(AuditObserver::class);
        }

        // Lesson text with fractions drawn properly; escapes everything else.
        Blade::directive('math', fn (string $text): string => '<?php echo \\'.MathText::class."::html({$text}); ?>");
    }
}

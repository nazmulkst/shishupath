<x-parents.page :title="__('parents.progress.title', ['name' => $child->nickname])">
    @php($digits = fn (int $n): string => \App\Support\BanglaDigits::convert($n))
    <div class="mt-4 flex items-center gap-4">
        <x-avatar :avatar="$child->avatar" />
        <p>{{ __('parents.progress.intro') }}</p>
    </div>

    <h2 class="mt-8 text-xl font-bold">{{ __('parents.progress.chapters') }}</h2>
    @if ($chapters === [])
        <p class="mt-2">{{ __('parents.progress.no_chapters') }}</p>
    @else
        <ol class="mt-3 space-y-3">
            @foreach ($chapters as $row)
                <li class="rounded-2xl border-2 border-emerald-200 bg-white p-4">
                    <p class="text-sm font-semibold text-emerald-700">{{ __('public.chapter_number', ['number' => $digits($row['position'])]) }}</p>
                    <p class="text-lg font-bold">{{ $row['title'] }}</p>
                    <p>{{ __('parents.progress.lessons_done', ['done' => $digits($row['done']), 'total' => $digits($row['total'])]) }}</p>
                    <div class="mt-1 h-3 rounded-full bg-emerald-100" aria-hidden="true"><div class="h-3 rounded-full bg-emerald-600" style="width: {{ intdiv(100 * $row['done'], $row['total']) }}%"></div></div>
                    @if ($row['hasQuiz'])
                        <p class="mt-2">
                            @if ($row['stars'] > 0)
                                {{ __('parents.progress.best_stars', ['stars' => $digits($row['stars']), 'max' => $digits(\App\Support\QuizScore::MAX_STARS)]) }}
                                <span class="text-amber-500" aria-hidden="true">{{ str_repeat('★', $row['stars']) }}</span>
                            @else
                                {{ __('parents.progress.no_quiz') }}
                            @endif
                        </p>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif

    <h2 class="mt-8 text-xl font-bold">{{ __('parents.progress.recent') }}</h2>
    @if ($attempts->isEmpty())
        <p class="mt-2">{{ __('parents.progress.no_attempts') }}</p>
    @else
        <ul class="mt-3 space-y-2">
            @foreach ($attempts as $attempt)
                <li>
                    <a href="{{ route('children.attempt', [$child, $attempt]) }}" class="flex min-h-12 flex-wrap items-center justify-between gap-x-3 rounded-2xl border-2 border-amber-300 bg-white p-3 focus-visible:outline-4 focus-visible:outline-amber-400">
                        <span class="font-bold underline">{{ $attempt->version?->title }}</span>
                        <span>{{ __('lesson.quiz.score', ['right' => $digits($attempt->right_count), 'total' => $digits($attempt->question_count)]) }} · <time datetime="{{ $attempt->finished_at->toIso8601String() }}">{{ $digits((int) $attempt->finished_at->setTimezone(config('shishupath.display_timezone'))->format('j')) }} {{ __('lesson.months')[(int) $attempt->finished_at->setTimezone(config('shishupath.display_timezone'))->format('n')] }}</time></span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
    <p class="mt-6"><x-parents.link href="{{ route('parent.home') }}">{{ __('parents.back') }}</x-parents.link></p>
</x-parents.page>

@php
    $courseName = $course->subject->name.' · '.$course->schoolClass->name;
    $number = __('public.chapter_number', ['number' => \App\Support\BanglaDigits::convert($chapter->position)]);
@endphp
<x-layouts.public :title="$chapter->title" :description="$chapter->summary">
    <x-breadcrumbs :items="[
        __('public.home') => route('home'),
        $courseName => route('course', [$course->schoolClass->level, $course->subject->slug]),
        $chapter->title => null,
    ]" />
    <p class="font-semibold text-emerald-700">{{ $number }}</p>
    <h1 class="text-3xl font-bold text-emerald-800">{{ $chapter->title }}</h1>
    @if ($chapter->summary)
        <div class="mt-4 flex items-start gap-3">
            <x-baghu />
            <p class="rounded-2xl bg-white p-4 shadow-sm">{{ $chapter->summary }}</p>
        </div>
    @endif
    @vite('resources/js/progress.js')
    <h2 class="mt-8 text-xl font-bold">{{ __('public.lessons') }}</h2>
    <ol class="mt-3 space-y-3">
        @foreach ($lessons as $lesson)
            <li>
                <a href="{{ route('lesson', [$course->schoolClass->level, $course->subject->slug, $chapter->slug, $lesson->slug]) }}"
                   class="flex min-h-16 items-center gap-4 rounded-2xl border-2 border-emerald-300 bg-white p-4 shadow-sm focus-visible:outline-4 focus-visible:outline-amber-400">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-amber-400 text-lg font-bold text-amber-950">{{ \App\Support\BanglaDigits::convert($loop->iteration) }}</span>
                    <span class="text-xl font-bold">{{ $lesson->publishedVersion->title }}</span>
                    <span data-done-for="{{ $lesson->id }}" hidden class="ml-auto shrink-0 text-2xl font-bold text-emerald-700"><span aria-hidden="true">✔</span><span class="sr-only">{{ __('public.done') }}</span></span>
                </a>
            </li>
        @endforeach
    </ol>
    @if ($quiz)
        <a href="{{ route('quiz', [$course->schoolClass->level, $course->subject->slug, $chapter->slug]) }}"
           class="mt-6 flex min-h-16 items-center gap-4 rounded-2xl border-2 border-amber-400 bg-amber-100 p-4 shadow-sm focus-visible:outline-4 focus-visible:outline-amber-400">
            <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-emerald-600 text-xl font-bold text-white" aria-hidden="true">★</span>
            <span><span class="block text-sm font-semibold text-amber-900">{{ __('public.quiz') }}</span><span class="text-xl font-bold">{{ $quiz->publishedVersion->title }}</span></span>
            @foreach ([1, 2, 3] as $stars)
                <span data-stars-for="{{ $quiz->id }}" data-stars="{{ $stars }}" hidden class="ml-auto shrink-0 text-2xl text-amber-500" role="img" aria-label="{{ __('lesson.quiz.stars', ['stars' => \App\Support\BanglaDigits::convert($stars), 'max' => \App\Support\BanglaDigits::convert(\App\Support\QuizScore::MAX_STARS)]) }}">{{ str_repeat('★', $stars) }}<span class="text-slate-300">{{ str_repeat('★', 3 - $stars) }}</span></span>
            @endforeach
        </a>
    @endif
</x-layouts.public>

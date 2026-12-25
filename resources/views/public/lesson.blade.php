@php
    $courseName = $course->subject->name.' · '.$course->schoolClass->name;
    $route = fn ($item) => route('lesson', [$course->schoolClass->level, $course->subject->slug, $chapter->slug, $item->slug]);
@endphp
<x-layouts.public :title="$version->title" :contentLang="$course->content_locale">
    <x-item-symbols />
    <x-breadcrumbs :items="[
        __('public.home') => route('home'),
        $courseName => route('course', [$course->schoolClass->level, $course->subject->slug]),
        $chapter->title => route('chapter', [$course->schoolClass->level, $course->subject->slug, $chapter->slug]),
        $version->title => null,
    ]" />
    <h1 class="mb-6 text-3xl font-bold text-emerald-800"@langOf($version->title)>{{ $version->title }}</h1>
    @vite(['resources/js/progress.js', 'resources/js/offline.js'])
    <div data-progress-lesson data-lesson="{{ $lesson->id }}" data-version="{{ $version->version }}" data-questions="{{ json_encode(\App\Support\VersionQuestions::practiceKeys($version)) }}" hidden></div>
    <div class="space-y-6">
        @foreach ($blocks as $block)
            @include('lessons.blocks.'.$block['type'], ['content' => $block['content'], 'blockIndex' => $loop->index])
        @endforeach
    </div>
    <nav class="mt-8 grid grid-cols-2 gap-3" aria-label="{{ __('public.lessons') }}">
        @if ($previous)
            <a href="{{ $route($previous) }}" rel="prev" class="flex min-h-12 items-center rounded-2xl border-2 border-emerald-300 bg-white p-3 font-bold text-emerald-800 focus-visible:outline-4 focus-visible:outline-amber-400">← {{ __('public.previous') }}</a>
        @else
            <span></span>
        @endif
        @if ($next)
            <a href="{{ $route($next) }}" rel="next" class="flex min-h-12 items-center justify-end rounded-2xl bg-emerald-600 p-3 font-bold text-white focus-visible:outline-4 focus-visible:outline-amber-400">{{ __('public.next') }} →</a>
        @elseif ($quiz)
            <a href="{{ route('quiz', [$course->schoolClass->level, $course->subject->slug, $chapter->slug]) }}" class="flex min-h-12 items-center justify-end rounded-2xl bg-emerald-600 p-3 text-right font-bold text-white focus-visible:outline-4 focus-visible:outline-amber-400">{{ __('public.quiz') }} →</a>
        @else
            <a href="{{ route('chapter', [$course->schoolClass->level, $course->subject->slug, $chapter->slug]) }}" class="flex min-h-12 items-center justify-end rounded-2xl bg-emerald-600 p-3 text-right font-bold text-white focus-visible:outline-4 focus-visible:outline-amber-400">{{ __('public.back_to_chapter') }}</a>
        @endif
    </nav>
</x-layouts.public>

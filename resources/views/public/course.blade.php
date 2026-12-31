@php($courseName = $course->subject->name.' · '.$course->schoolClass->name)
<x-layouts.public :title="$courseName">
    <x-breadcrumbs :items="[__('public.home') => route('home'), $courseName => null]" />
    <h1 class="text-3xl font-bold text-emerald-800">{{ $courseName }}</h1>
    <h2 class="sr-only">{{ __($course->inUnits() ? 'public.units' : 'public.chapters') }}</h2>
    <ol class="mt-6 space-y-3">
        @foreach ($chapters as $chapter)
            @php($number = $course->chapterNumber($chapter->position))
            <li>
                @if ($chapter->live_lessons_count > 0)
                    <a href="{{ route('chapter', [$course->schoolClass->level, $course->subject->slug, $chapter->slug]) }}"
                       class="flex min-h-16 items-center justify-between gap-3 rounded-2xl border-2 border-emerald-300 bg-white p-4 shadow-sm focus-visible:outline-4 focus-visible:outline-amber-400">
                        <span><span class="block text-sm font-semibold text-emerald-700">{{ $number }}</span><span class="text-xl font-bold"@langOf($chapter->title)>{{ $chapter->title }}</span>@if ($chapter->title_en)<span lang="en" class="block text-base text-emerald-700">{{ $chapter->title_en }}</span>@endif</span>
                        <span class="rounded-full bg-emerald-600 px-4 py-2 text-base font-bold text-white">{{ __('public.start') }}</span>
                    </a>
                @else
                    <div class="flex min-h-16 items-center justify-between gap-3 rounded-2xl border-2 border-dashed border-amber-200 bg-amber-50/60 p-4 text-slate-600">
                        <span><span class="block text-sm font-semibold">{{ $number }}</span><span class="text-xl font-semibold"@langOf($chapter->title)>{{ $chapter->title }}</span>@if ($chapter->title_en)<span lang="en" class="block text-base">{{ $chapter->title_en }}</span>@endif</span>
                        <span class="shrink-0 rounded-full bg-amber-100 px-3 py-1 text-sm font-medium text-amber-900">{{ __('public.coming_soon') }}</span>
                    </div>
                @endif
            </li>
        @endforeach
    </ol>
</x-layouts.public>

@php($courseName = $course->subject->name.' · '.$course->schoolClass->name)
<x-layouts.public :title="$version->title" :contentLang="$course->content_locale">
    <x-breadcrumbs :items="[
        __('public.home') => route('home'),
        $courseName => route('course', [$course->schoolClass->level, $course->subject->slug]),
        $chapter->title => $quiz['back'],
        $version->title => null,
    ]" />
    <h1 class="mb-6 text-3xl font-bold text-emerald-800"@langOf($version->title)>{{ $version->title }}</h1>
    @vite(['resources/js/progress.js', 'resources/js/offline.js'])
    <div class="space-y-6">
        @include('lessons.blocks.quiz', ['content' => ['questions' => $questions], 'attempt' => $attempt, 'progress' => ['lesson' => $version->lesson_id, 'version' => $version->version]])
    </div>
</x-layouts.public>

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="robots" content="noindex, nofollow">
        <title>{{ __('admin.lessons.preview') }}: {{ $lesson->title }}</title>
        @vite('resources/css/app.css')
    </head>
    <body class="min-h-screen bg-amber-50 font-sans text-slate-800 antialiased">
        <p class="bg-amber-300 px-4 py-3 text-center font-semibold text-amber-950">{{ __('admin.lessons.preview_banner') }}</p>
        <main class="mx-auto max-w-xl space-y-6 px-4 py-8">
            <h1 class="text-3xl font-bold text-emerald-700">{{ $lesson->title }}</h1>
            @foreach ($blocks as $block)
                @include('lessons.blocks.'.$block['type'], ['content' => $block['content']])
            @endforeach
        </main>
    </body>
</html>

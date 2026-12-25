@props(['title' => null, 'description' => null, 'noindex' => false, 'contentLang' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title ? $title.' · ' : '' }}{{ config('app.name') }}</title>
        <meta name="description" content="{{ $description ?? __('public.description') }}">
        @if ($noindex)<meta name="robots" content="noindex, nofollow">@endif
        <meta name="theme-color" content="#047857">
        <link rel="manifest" href="{{ route('offline.manifest', absolute: false) }}">
        <link rel="apple-touch-icon" href="/icons/baghu-180.png">
        @vite('resources/css/app.css')
    </head>
    <body data-worker="{{ route('offline.worker', absolute: false) }}" class="min-h-screen bg-amber-50 font-sans text-lg leading-relaxed text-slate-800 antialiased">
        @isset($banner){{ $banner }}@endisset
        <header class="bg-emerald-700">
            <div class="mx-auto flex max-w-2xl items-center px-4">
                <a href="{{ route('home') }}" class="flex min-h-12 items-center gap-2 text-xl font-bold text-white focus-visible:outline-4 focus-visible:outline-amber-300">
                    <x-baghu class="h-9 w-9" />{{ config('app.name') }}
                </a>
                <span data-child-name hidden class="ml-auto max-w-40 truncate rounded-full bg-emerald-50 px-3 py-1 font-bold text-emerald-900"></span>
            </div>
        </header>
        <main class="mx-auto max-w-2xl px-4 py-6" @if ($contentLang) lang="{{ $contentLang }}" @endif>
            {{ $slot }}
        </main>
        <footer class="mx-auto max-w-2xl px-4 pb-8 text-center text-sm text-slate-600">
            <p>{{ __('public.footer') }}</p>
            <nav class="mt-2 flex flex-wrap justify-center gap-x-6">
                <a href="{{ route('parent.home') }}" class="inline-flex min-h-12 items-center underline">{{ __('parents.area') }}</a>
                <a href="{{ route('privacy') }}" class="inline-flex min-h-12 items-center underline">{{ __('parents.privacy') }}</a>
            </nav>
        </footer>
    </body>
</html>

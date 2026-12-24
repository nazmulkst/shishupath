<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ config('app.name') }}</title>
        @vite('resources/css/app.css')
    </head>
    <body class="min-h-screen bg-amber-50 font-sans text-slate-800 antialiased">
        <main class="mx-auto max-w-xl px-4 py-10">
            <header class="text-center">
                <h1 class="text-4xl font-bold text-emerald-700">{{ config('app.name') }}</h1>
                <p class="mt-4 text-lg leading-relaxed">{{ __('home.tagline') }}</p>
            </header>

            <section class="mt-10" aria-labelledby="subjects-heading">
                <h2 id="subjects-heading" class="sr-only">{{ __('home.subjects_heading') }}</h2>
                <ul class="grid gap-4 sm:grid-cols-2">
                    @foreach (['math', 'english'] as $subject)
                        <li class="rounded-2xl border border-amber-200 bg-white p-6 shadow-sm">
                            <p class="text-2xl font-semibold">{{ __('home.subjects.'.$subject) }}</p>
                            <p class="mt-3 inline-block rounded-full bg-amber-100 px-3 py-1 text-sm font-medium text-amber-800">
                                {{ __('home.coming_soon') }}
                            </p>
                        </li>
                    @endforeach
                </ul>
            </section>
        </main>
    </body>
</html>

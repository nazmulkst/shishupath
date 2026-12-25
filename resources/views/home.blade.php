<x-layouts.public>
    <header class="flex flex-col items-center pt-4 text-center">
        <x-baghu class="h-28 w-28" />
        <h1 class="mt-2 text-4xl font-bold text-emerald-700">{{ config('app.name') }}</h1>
        <p class="mt-4">{{ __('home.tagline') }}</p>
    </header>

    <section class="mt-10" aria-labelledby="subjects-heading">
        <h2 id="subjects-heading" class="sr-only">{{ __('home.subjects_heading') }}</h2>
        <ul class="grid gap-4 sm:grid-cols-2">
            @foreach ($subjects as $subject)
                @php($name = __('home.subjects.'.$subject['slug']))
                <li>
                    @if ($subject['open'])
                        <a href="{{ route('course', [4, $subject['slug']]) }}" class="flex min-h-32 flex-col justify-between rounded-3xl border-2 border-emerald-300 bg-white p-6 shadow-sm focus-visible:outline-4 focus-visible:outline-amber-400">
                            <span class="text-2xl font-bold"@langOf($name)>{{ $name }}</span>
                            <span class="mt-3 inline-flex min-h-12 items-center justify-center rounded-full bg-emerald-600 px-5 font-bold text-white">{{ __('home.start') }}</span>
                        </a>
                    @else
                        <div class="flex min-h-32 flex-col justify-between rounded-3xl border-2 border-dashed border-amber-200 bg-amber-50/60 p-6">
                            <span class="text-2xl font-semibold"@langOf($name)>{{ $name }}</span>
                            <span class="mt-3 inline-block self-start rounded-full bg-amber-100 px-3 py-1 text-sm font-medium text-amber-900">{{ __('home.coming_soon') }}</span>
                        </div>
                    @endif
                </li>
            @endforeach
        </ul>
    </section>

    <x-saved-chapters />
    @vite('resources/js/offline.js')
</x-layouts.public>

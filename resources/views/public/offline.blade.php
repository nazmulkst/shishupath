{{-- Shown by the service worker when there is no internet and the page was not saved. --}}
<x-layouts.public :title="__('offline.title')" :noindex="true">
    <div class="mt-6 flex flex-col items-center gap-4 text-center">
        <x-baghu mood="thinking" class="h-28 w-28" />
        <h1 class="text-3xl font-bold text-emerald-800">{{ __('offline.title') }}</h1>
        <p>{{ __('offline.text') }}</p>
        <p class="text-base text-slate-600">{{ __('offline.quiz') }}</p>
        {{-- An empty href opens the page that was asked for again. --}}
        <a href="" class="inline-flex min-h-12 items-center rounded-2xl bg-emerald-600 px-6 font-bold text-white focus-visible:outline-4 focus-visible:outline-amber-400">{{ __('offline.try_page_again') }}</a>
    </div>
    <x-saved-chapters />
    @vite('resources/js/offline.js')
    <p data-saved-none hidden class="mt-8 rounded-2xl bg-white p-4 shadow-sm">{{ __('offline.none') }}</p>
</x-layouts.public>

{{-- Chapters kept on this phone. offline.js fills the list; hidden when there are none. --}}
<section data-saved-chapters hidden {{ $attributes->merge(['class' => 'mt-8']) }} aria-labelledby="saved-heading">
    <h2 id="saved-heading" class="text-xl font-bold">{{ __('offline.saved_heading') }}</h2>
    <ul class="mt-3 space-y-3"></ul>
    <template>
        <li>
            <a class="flex min-h-14 items-center gap-3 rounded-2xl border-2 border-emerald-300 bg-white p-4 font-bold shadow-sm focus-visible:outline-4 focus-visible:outline-amber-400">
                <span aria-hidden="true" class="text-emerald-700">✔</span><span data-title></span>
            </a>
        </li>
    </template>
</section>

<section class="rounded-2xl border border-amber-200 bg-white p-5 shadow-sm">
    <h2 class="text-xl font-semibold text-emerald-800">{{ __('lesson.headings.'.$type) }}</h2>
    @if (! empty($content['character']))
        <p class="mt-2 text-sm font-medium text-amber-700">{{ __('lesson.characters.'.$content['character']) }}</p>
    @endif
    <div class="mt-3 space-y-3 leading-relaxed">{{ $slot }}</div>
</section>

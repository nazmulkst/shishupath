@php
    $character = $content['character'] ?? null;
    $mood = ['steps' => 'thinking', 'mistake' => 'careful'][$type] ?? 'happy';
    $tone = [
        'objectives' => 'border-emerald-200 bg-emerald-50',
        'mistake' => 'border-rose-200 bg-rose-50',
        'summary' => 'border-sky-200 bg-sky-50',
    ][$type] ?? 'border-amber-200 bg-white';
@endphp
<section class="rounded-3xl border-2 {{ $tone }} p-5 shadow-sm">
    <h2 class="text-xl font-bold text-emerald-800">{{ __('lesson.headings.'.$type) }}</h2>
    @if ($character)
        <div class="mt-3 rounded-2xl bg-amber-100 p-4">
            <p class="flex items-center gap-3 font-semibold text-amber-900">
                <x-baghu :mood="$mood" class="h-14 w-14" />{{ __('lesson.characters.'.$character) }}
            </p>
            <div class="mt-3 space-y-3">{{ $slot }}</div>
        </div>
    @else
        <div class="mt-3 space-y-3">{{ $slot }}</div>
    @endif
</section>

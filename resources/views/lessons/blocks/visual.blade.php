@php
    $groups = (int) $content['diagram']['groups'];
    $perGroup = (int) $content['diagram']['per_group'];
    $icon = \App\Support\ItemIcon::for($content['diagram']['item']);
    // Even rows: up to 5 per row, so "4 in each" reads as 4.
    $columns = min($perGroup, $perGroup === 6 ? 3 : 5);
@endphp
@component('lessons.blocks._card', ['type' => 'visual', 'content' => $content])
    <div class="flex flex-wrap justify-center gap-3" role="img" aria-label="{{ $content['caption'] }}">
        @for ($g = 0; $g < $groups; $g++)
            <div class="grid gap-1 rounded-2xl border-2 border-dashed border-amber-400 bg-amber-50 p-2" style="grid-template-columns: repeat({{ $columns }}, 2rem)">
                @for ($i = 0; $i < $perGroup; $i++)
                    <svg class="h-8 w-8" aria-hidden="true"><use href="#{{ $icon }}"/></svg>
                @endfor
            </div>
        @endfor
    </div>
    <p class="text-center font-semibold">{{ $content['caption'] }}</p>
@endcomponent

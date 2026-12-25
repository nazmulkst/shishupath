@php
    $perGroup = (int) $diagram['per_group'];
    $icon = \App\Support\ItemIcon::for($diagram['item']);
    // Even rows: up to 5 per row, so "4 in each" reads as 4.
    $columns = min($perGroup, $perGroup === 6 ? 3 : 5);
@endphp
<div class="flex flex-wrap justify-center gap-3" role="img" aria-label="{{ $caption }}">
    @for ($g = 0; $g < (int) $diagram['groups']; $g++)
        <div class="grid gap-1 rounded-2xl border-2 border-dashed border-amber-400 bg-amber-50 p-2" style="grid-template-columns: repeat({{ $columns }}, 2rem)">
            @for ($i = 0; $i < $perGroup; $i++)
                <svg class="h-8 w-8" aria-hidden="true"><use href="#{{ $icon }}"/></svg>
            @endfor
        </div>
    @endfor
</div>

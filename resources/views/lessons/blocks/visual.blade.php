@php
    $groups = (int) $content['diagram']['groups'];
    $perGroup = (int) $content['diagram']['per_group'];
@endphp
@component('lessons.blocks._card', ['type' => 'visual', 'content' => $content])
    <div class="flex flex-wrap gap-3" role="img" aria-label="{{ $content['caption'] }}">
        @for ($g = 0; $g < $groups; $g++)
            <div class="flex flex-wrap gap-1 rounded-xl border-2 border-amber-300 bg-amber-100 p-2">
                @for ($i = 0; $i < $perGroup; $i++)
                    <svg class="h-6 w-6" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="13" r="9" fill="#f59e0b"/><path d="M12 4c1-2 3-3 5-3" stroke="#15803d" stroke-width="2" fill="none"/></svg>
                @endfor
            </div>
        @endfor
    </div>
    <p class="text-sm">{{ $content['caption'] }}</p>
@endcomponent

@component('lessons.blocks._card', ['type' => 'objectives', 'content' => $content])
    <ul class="space-y-2">
        @foreach ($content['items'] as $item)
            <li class="flex gap-2"><span aria-hidden="true" class="text-emerald-600">★</span><span>@math($item)</span></li>
        @endforeach
    </ul>
@endcomponent

@component('lessons.blocks._card', ['type' => 'summary', 'content' => $content])
    <ul class="list-disc space-y-1 ps-6">
        @foreach ($content['items'] as $item)
            <li>{{ $item }}</li>
        @endforeach
    </ul>
@endcomponent

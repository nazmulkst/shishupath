@component('lessons.blocks._card', ['type' => 'visual', 'content' => $content])
    @include('lessons.diagrams.'.$content['diagram']['kind'], ['diagram' => $content['diagram'], 'caption' => $content['caption']])
    <p class="text-center font-semibold">@math($content['caption'])</p>
@endcomponent

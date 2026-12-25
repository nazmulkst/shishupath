@component('lessons.blocks._card', ['type' => 'explanation', 'content' => $content])
    <p>@math($content['text'])</p>
@endcomponent

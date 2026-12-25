@component('lessons.blocks._card', ['type' => 'story', 'content' => $content])
    <p>@math($content['text'])</p>
@endcomponent

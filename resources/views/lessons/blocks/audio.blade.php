@component('lessons.blocks._card', ['type' => 'audio', 'content' => $content])
    <p lang="en">{{ $content['transcript'] }}</p>
@endcomponent

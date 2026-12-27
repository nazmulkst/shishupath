@component('lessons.blocks._card', ['type' => 'explanation', 'content' => $content])
    {{-- One paragraph per line, so a dialogue keeps its lines. --}}
    @foreach (preg_split('/\R+/u', trim($content['text'])) as $paragraph)
        <p>@math($paragraph)</p>
    @endforeach
@endcomponent

@component('lessons.blocks._card', ['type' => 'steps', 'content' => $content])
    <p><span class="font-semibold">{{ __('lesson.problem') }}:</span> {{ $content['problem'] }}</p>
    @include('lessons.blocks._steps', ['steps' => $content['steps']])
    <p><span class="font-semibold">{{ __('lesson.answer') }}:</span> {{ $content['answer'] }}</p>
@endcomponent

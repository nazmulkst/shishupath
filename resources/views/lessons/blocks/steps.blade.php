@component('lessons.blocks._card', ['type' => 'steps', 'content' => $content])
    <p class="rounded-xl bg-white p-3 font-semibold">{{ __('lesson.problem') }}: @math($content['problem'])</p>
    @include('lessons.blocks._steps', ['steps' => $content['steps']])
    @isset($content['column'])
        @include('lessons.diagrams.column', ['diagram' => $content['column']])
    @endisset
    <p class="rounded-xl bg-emerald-100 p-3 font-bold text-emerald-900">{{ __('lesson.answer') }}: @math($content['answer'])</p>
@endcomponent

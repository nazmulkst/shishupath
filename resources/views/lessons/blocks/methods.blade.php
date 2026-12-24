@component('lessons.blocks._card', ['type' => 'methods', 'content' => $content])
    <p><span class="font-semibold">{{ __('lesson.problem') }}:</span> {{ $content['problem'] }}</p>
    @foreach ($content['methods'] as $method)
        <div class="rounded-xl bg-emerald-50 p-3">
            <h3 class="font-semibold text-emerald-900">{{ $method['name'] }}</h3>
            @include('lessons.blocks._steps', ['steps' => $method['steps']])
        </div>
    @endforeach
    <p><span class="font-semibold">{{ __('lesson.answer') }}:</span> {{ $content['answer'] }}</p>
@endcomponent

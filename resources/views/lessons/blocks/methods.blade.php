@component('lessons.blocks._card', ['type' => 'methods', 'content' => $content])
    <p class="rounded-xl bg-amber-50 p-3 text-center text-2xl font-bold">@math($content['problem'])</p>
    @foreach ($content['methods'] as $method)
        <div class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
            <h3 class="mb-3 font-bold text-emerald-900">{{ \App\Support\BanglaDigits::convert($loop->iteration) }}. @math($method['name'])</h3>
            @include('lessons.blocks._steps', ['steps' => $method['steps']])
            @isset($method['column'])
                <div class="mt-3">@include('lessons.diagrams.column', ['diagram' => $method['column']])</div>
            @endisset
        </div>
    @endforeach
    <p class="rounded-xl bg-emerald-100 p-3 font-bold text-emerald-900">{{ __('lesson.answer') }}: @math($content['answer'])</p>
@endcomponent

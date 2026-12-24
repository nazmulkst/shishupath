@component('lessons.blocks._card', ['type' => 'mistake', 'content' => $content])
    <p><span class="font-semibold text-red-700">{{ __('lesson.wrong') }}:</span> {{ $content['wrong'] }}</p>
    <p><span class="font-semibold">{{ __('lesson.why') }}:</span> {{ $content['why'] }}</p>
    <p><span class="font-semibold text-emerald-700">{{ __('lesson.fix') }}:</span> {{ $content['fix'] }}</p>
@endcomponent

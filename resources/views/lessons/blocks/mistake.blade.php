@component('lessons.blocks._card', ['type' => 'mistake', 'content' => $content])
    <p><span class="font-bold text-rose-700">✗ {{ __('lesson.wrong') }}:</span> {{ $content['wrong'] }}</p>
    <p><span class="font-bold">{{ __('lesson.why') }}:</span> {{ $content['why'] }}</p>
    <p><span class="font-bold text-emerald-700">✓ {{ __('lesson.fix') }}:</span> {{ $content['fix'] }}</p>
@endcomponent

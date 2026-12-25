@component('lessons.blocks._card', ['type' => 'audio', 'content' => ['character' => 'guide']])
    <p>{{ __('lesson.audio.intro') }}</p>
    <ul class="space-y-3">
        @foreach ($content['lines'] ?? [] as $line)
            <li class="rounded-2xl bg-white p-3">
                <p lang="en" class="text-2xl font-bold text-slate-900">{{ $line['en'] }}</p>
                @isset($line['bn'])
                    <p class="text-base text-slate-600">{{ $line['bn'] }}</p>
                @endisset
                @isset($line['src'])
                    <audio controls preload="none" src="{{ $line['src'] }}" class="mt-2 h-12 w-full">{{ __('lesson.audio.unsupported') }}</audio>
                @endisset
            </li>
        @endforeach
    </ul>
@endcomponent

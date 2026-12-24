<ol class="list-decimal space-y-2 ps-6">
    @foreach ($steps as $step)
        <li>
            {{ $step['text'] }}
            @if (! empty($step['math']))
                <span class="mt-1 block font-semibold">{{ $step['math'] }}</span>
            @endif
        </li>
    @endforeach
</ol>

{{-- Whole circles cut into equal parts, with the parts taken coloured. --}}
<div class="space-y-4" role="img" aria-label="{{ $caption }}">
    @foreach (array_map(\App\Support\Fraction::parse(...), $diagram['fractions']) as $fraction)
        <div aria-hidden="true" class="flex items-center justify-center gap-2">
            <span class="w-9 shrink-0 text-center text-xl font-bold">@math(\App\Support\BanglaDigits::convert($fraction->top.'/'.$fraction->bottom))</span>
            @for ($w = 0; $w < $fraction->wholes(); $w++)
                <svg viewBox="0 0 80 80" class="h-20 w-20 shrink">
                    @for ($part = 0; $part < $fraction->bottom; $part++)
                        @php
                            $fill = $w * $fraction->bottom + $part < $fraction->top ? '#f59e0b' : '#fff';
                            [$a, $b] = [2 * M_PI * $part / $fraction->bottom, 2 * M_PI * ($part + 1) / $fraction->bottom];
                        @endphp
                        @if ($fraction->bottom === 1)
                            <circle cx="40" cy="40" r="37" fill="{{ $fill }}" stroke="#475569" stroke-width="1.5"/>
                        @else
                            <path d="M40 40L{{ round(40 + 37 * sin($a), 2) }} {{ round(40 - 37 * cos($a), 2) }}A37 37 0 0 1 {{ round(40 + 37 * sin($b), 2) }} {{ round(40 - 37 * cos($b), 2) }}Z" fill="{{ $fill }}" stroke="#475569" stroke-width="1.5" stroke-linejoin="round"/>
                        @endif
                    @endfor
                </svg>
            @endfor
        </div>
    @endforeach
</div>

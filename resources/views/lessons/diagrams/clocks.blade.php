{{-- One or two clock faces. The hour hand moves on with the minutes. --}}
@php
    $bn = \App\Support\BanglaDigits::convert(...);
@endphp
<div class="flex justify-center gap-4" role="img" aria-label="{{ $caption }}">
    @foreach ($diagram['times'] as $time)
        @php
            [$hour, $minute] = array_map(intval(...), explode(':', $time));
            $at = fn (float $turn, float $r): string => round(60 + $r * sin(2 * M_PI * $turn), 1).' '.round(60 - $r * cos(2 * M_PI * $turn), 1);
        @endphp
        <div aria-hidden="true" class="w-36 text-center text-lg font-bold">
            <svg viewBox="0 0 120 120" class="w-full" text-anchor="middle" font-size="13" font-weight="700" fill="#1e293b">
                <circle cx="60" cy="60" r="56" fill="#fff" stroke="#0284c7" stroke-width="5"/>
                @for ($n = 1; $n <= 12; $n++)
                    @php
                        [$x, $y] = explode(' ', $at($n / 12, 43));
                    @endphp
                    <text x="{{ $x }}" y="{{ $y + 4.5 }}">{{ $bn($n) }}</text>
                @endfor
                <path d="M60 60L{{ $at(($hour + $minute / 60) / 12, 23) }}" stroke="#dc2626" stroke-width="5" stroke-linecap="round"/>
                <path d="M60 60L{{ $at($minute / 60, 34) }}" stroke="#1e293b" stroke-width="3" stroke-linecap="round"/>
                <circle cx="60" cy="60" r="4"/>
            </svg>
            {{ $bn($time) }}
        </div>
    @endforeach
</div>

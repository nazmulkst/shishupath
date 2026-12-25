{{-- Up to four angles side by side, each with its size. 90° gets the square corner. --}}
<div class="flex flex-wrap justify-center gap-3" role="img" aria-label="{{ $caption }}">
    @foreach ($diagram['angles'] as $angle)
        @php
            $angle = (int) $angle;
            $x = $angle > 90 ? 70 : 34;
            $at = fn (float $degrees, float $r): string => round($x + $r * cos(deg2rad($degrees)), 1).' '.round(82 - $r * sin(deg2rad($degrees)), 1);
        @endphp
        <svg viewBox="0 0 140 112" class="w-32 rounded-xl bg-sky-50" aria-hidden="true">
            @if ($angle === 90)
                <path d="M{{ $x + 14 }} 82V68H{{ $x }}" fill="none" stroke="#0284c7" stroke-width="2.5"/>
            @else
                <path d="M{{ $x }} 82L{{ $at(0, 20) }}A20 20 0 0 0 {{ $at($angle, 20) }}Z" fill="#7dd3fc"/>
            @endif
            <path d="M{{ $x + 62 }} 82H{{ $x }}L{{ $at($angle, 62) }}" fill="none" stroke="#1e293b" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <text x="70" y="104" text-anchor="middle" font-size="18" font-weight="700" fill="#0c4a6e">{{ \App\Support\BanglaDigits::convert($angle) }}°</text>
        </svg>
    @endforeach
</div>

{{-- Equal jumps along a line. Long labels take turns on two rows. --}}
@php
    [$from, $step, $jumps] = [(int) $diagram['from'], (int) $diagram['step'], (int) $diagram['jumps']];
    $mark = isset($diagram['mark']) ? (int) $diagram['mark'] : null;
    $label = fn (int $n): string => \App\Support\BanglaDigits::grouped((string) $n);
    // Room at both ends for half of the longest label.
    $edge = max(25, mb_strlen($label($from + $step * $jumps)) * 5);
    $gap = (320 - 2 * $edge) / $jumps;
    $twoRows = mb_strlen($label($from + $step * $jumps)) * 9 > $gap;
    $showStep = mb_strlen($label($step)) * 8 + 8 < $gap;
@endphp
<svg viewBox="0 0 320 {{ $twoRows ? 104 : 86 }}" class="w-full" role="img" aria-label="{{ $caption }}">
    <path d="M8 50H312" stroke="#334155" stroke-width="2"/><path d="M306 45l7 5-7 5" fill="none" stroke="#334155" stroke-width="2"/>
    @for ($i = 0; $i <= $jumps; $i++)
        @php
            $x = round($edge + $gap * $i, 1);
            $n = $from + $step * $i;
        @endphp
        @if ($i < $jumps)
            <path d="M{{ $x }} 46q{{ round($gap / 2, 1) }} -34 {{ round($gap, 1) }} 0" fill="none" stroke="#f59e0b" stroke-width="2.5"/>
            @if ($showStep)
                <text x="{{ round($x + $gap / 2, 1) }}" y="20" text-anchor="middle" font-size="12" fill="#92400e">+{{ $label($step) }}</text>
            @endif
        @endif
        <circle cx="{{ $x }}" cy="50" r="{{ $n === $mark ? 7 : 4 }}" fill="{{ $n === $mark ? '#dc2626' : '#059669' }}"/>
        <text x="{{ $x }}" y="{{ $twoRows && $i % 2 === 1 ? 96 : 76 }}" text-anchor="middle" font-size="15" font-weight="{{ $n === $mark ? 700 : 500 }}" fill="{{ $n === $mark ? '#dc2626' : '#1e293b' }}">{{ $label($n) }}</text>
    @endfor
</svg>

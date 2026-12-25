{{-- A number line with every tenth marked, like a ruler, and chosen decimals in red. --}}
@php
    [$start, $wholes] = [(int) $diagram['start'], (int) $diagram['wholes']];
    $x = fn (float $n): float => round(24 + ($n - $start) * 272 / $wholes, 1);
    $bn = fn (int|string $n): string => \App\Support\BanglaDigits::convert($n);
@endphp
<svg viewBox="0 0 320 84" class="w-full" role="img" aria-label="{{ $caption }}" text-anchor="middle">
    <path d="M10 48H312" stroke="#334155" stroke-width="2"/><path d="M306 43l7 5-7 5" fill="none" stroke="#334155" stroke-width="2"/>
    @for ($i = 0; $i <= $wholes * 10; $i++)
        @php($long = $i % 10 === 0)
        <path d="M{{ $x($start + $i / 10) }} {{ $long ? 38 : 43 }}V{{ $long ? 58 : 53 }}" stroke="#334155" stroke-width="{{ $long ? 2.5 : 1.2 }}"/>
        @if ($long)
            <text x="{{ $x($start + $i / 10) }}" y="76" font-size="16" font-weight="600" fill="#1e293b">{{ $bn($start + intdiv($i, 10)) }}</text>
        @endif
    @endfor
    @foreach ($diagram['points'] as $point)
        <path d="M{{ $x((float) $point) }} 22V46" stroke="#dc2626" stroke-width="2"/>
        <circle cx="{{ $x((float) $point) }}" cy="48" r="5" fill="#dc2626"/>
        <text x="{{ $x((float) $point) }}" y="16" font-size="16" font-weight="700" fill="#dc2626">{{ $bn($point) }}</text>
    @endforeach
</svg>

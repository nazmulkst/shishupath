{{-- An angle on a protractor. The scale starts at 0 on the right, under the fixed arm. --}}
@php
    $angle = (int) $diagram['angle'];
    $bn = fn (int $n): string => \App\Support\BanglaDigits::convert($n);
    $at = fn (float $degrees, float $r): string => round(160 + $r * cos(deg2rad($degrees)), 1).' '.round(150 - $r * sin(deg2rad($degrees)), 1);
@endphp
<svg viewBox="0 0 320 172" class="w-full" role="img" aria-label="{{ $caption }}" text-anchor="middle" font-size="10" fill="#1e293b">
    <path d="M30 150A130 130 0 0 1 290 150Z" fill="#fef9c3" stroke="#a16207" stroke-width="2"/>
    @for ($d = 0; $d <= 180; $d += 5)
        <path d="M{{ $at($d, 130) }}L{{ $at($d, $d % 10 === 0 ? 119 : 124) }}" stroke="#a16207"/>
    @endfor
    @for ($d = 0; $d <= 180; $d += 10)
        @php
            [$x, $y] = explode(' ', $at($d, 107));
        @endphp
        <text x="{{ $x }}" y="{{ $y + ($d % 180 === 0 ? -1 : 4) }}" @if ($d === 90) font-size="12" font-weight="700" @endif>{{ $bn($d) }}</text>
    @endfor
    <path d="M160 150L{{ $at(0, 38) }}A38 38 0 0 0 {{ $at($angle, 38) }}Z" fill="#fca5a5"/>
    <path d="M{{ $at(0, 150) }}L160 150L{{ $at($angle, 146) }}" fill="none" stroke="#dc2626" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
    <circle cx="160" cy="150" r="4.5"/>
    @php
        [$x, $y] = explode(' ', $at($angle / 2, 62));
    @endphp
    <text x="{{ $x }}" y="{{ $y + 5 }}" font-size="17" font-weight="700" fill="#b91c1c">{{ $bn($angle) }}°</text>
</svg>

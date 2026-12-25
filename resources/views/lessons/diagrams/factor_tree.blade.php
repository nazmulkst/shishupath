{{-- Splits off the smallest prime factor each time. Primes stand in green boxes. --}}
@php
    $primes = \App\Support\Factors::primes((int) $diagram['of']);
    $levels = count($primes) - 1;
    $bn = fn (int $n): string => \App\Support\BanglaDigits::convert($n);
    $x = 160 - 14 * ($levels - 1);
    $y = 22;
    $rest = (int) $diagram['of'];
@endphp
<svg viewBox="0 0 320 {{ 50 * $levels + 44 }}" class="w-full" role="img" aria-label="{{ $caption }}" text-anchor="middle" font-size="17" font-weight="700" stroke-width="2">
    @for ($i = 0; $i < $levels; $i++)
        <path d="M{{ $x - 28 }} {{ $y + 50 }}L{{ $x }} {{ $y }}L{{ $x + 28 }} {{ $y + 50 }}" fill="none" stroke="#64748b"/>
        <circle cx="{{ $x }}" cy="{{ $y }}" r="19" fill="#fef3c7" stroke="#f59e0b"/>
        <text x="{{ $x }}" y="{{ $y + 6 }}" fill="#1e293b">{{ $bn($rest) }}</text>
        <rect x="{{ $x - 47 }}" y="{{ $y + 34 }}" width="38" height="32" rx="6" fill="#d1fae5" stroke="#059669"/>
        <text x="{{ $x - 28 }}" y="{{ $y + 56 }}" fill="#064e3b">{{ $bn($primes[$i]) }}</text>
        @php
            $rest = intdiv($rest, $primes[$i]);
            $x += 28;
            $y += 50;
        @endphp
    @endfor
    <rect x="{{ $x - 19 }}" y="{{ $y - 16 }}" width="38" height="32" rx="6" fill="#d1fae5" stroke="#059669"/>
    <text x="{{ $x }}" y="{{ $y + 6 }}" fill="#064e3b">{{ $bn($rest) }}</text>
</svg>

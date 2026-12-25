{{-- A rectangle or square with the length of all four sides. --}}
@php
    [$length, $width] = [(int) $diagram['length'], (int) $diagram['width']];
    // To scale, but never too thin to see.
    $scale = min(170 / $length, 120 / $width);
    [$w, $h] = [round($length * $scale, 1), round(max($width * $scale, 36), 1)];
    [$x, $y] = [(320 - $w) / 2, 26];
    $label = fn (int $n): string => \App\Support\BanglaDigits::convert($n).' '.__('lesson.units.'.$diagram['unit']);
@endphp
<svg viewBox="0 0 320 {{ $h + 56 }}" class="w-full" role="img" aria-label="{{ $caption }}" font-size="16" font-weight="700" fill="#1e293b">
    <rect x="{{ $x }}" y="{{ $y }}" width="{{ $w }}" height="{{ $h }}" fill="#a7f3d0" stroke="#047857" stroke-width="3"/>
    <text x="160" y="17" text-anchor="middle">{{ $label($length) }}</text>
    <text x="160" y="{{ $y + $h + 21 }}" text-anchor="middle">{{ $label($length) }}</text>
    <text x="{{ $x - 8 }}" y="{{ $y + $h / 2 + 5 }}" text-anchor="end">{{ $label($width) }}</text>
    <text x="{{ $x + $w + 8 }}" y="{{ $y + $h / 2 + 5 }}">{{ $label($width) }}</text>
</svg>

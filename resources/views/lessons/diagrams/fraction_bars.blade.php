{{-- One bar for each fraction. Every whole is equally long, so bars can be compared. --}}
@php
    $fractions = array_map(\App\Support\Fraction::parse(...), $diagram['fractions']);
    $wholes = max(array_map(fn ($f) => $f->wholes(), $fractions));
    $width = 272 / $wholes;
@endphp
<div class="space-y-3" role="img" aria-label="{{ $caption }}">
    @foreach ($fractions as $i => $fraction)
        <div aria-hidden="true" class="flex items-center gap-2">
            <span class="w-9 shrink-0 text-center text-lg font-bold">@math(\App\Support\BanglaDigits::convert($fraction->top.'/'.$fraction->bottom))</span>
            <svg viewBox="0 0 276 32" class="min-w-0 flex-1">
                @for ($w = 0; $w < $fraction->wholes(); $w++)
                    @for ($part = 0; $part < $fraction->bottom; $part++)
                        <rect x="{{ round(2 + $width * ($w + $part / $fraction->bottom), 2) }}" y="3" width="{{ round($width / $fraction->bottom, 2) }}" height="26" fill="{{ $w * $fraction->bottom + $part < $fraction->top ? ['#f59e0b', '#10b981', '#38bdf8', '#fb7185'][$i] : '#fff' }}" stroke="#475569"/>
                    @endfor
                    <rect x="{{ round(2 + $width * $w, 2) }}" y="3" width="{{ round($width, 2) }}" height="26" fill="none" stroke="#1e293b" stroke-width="2.5"/>
                @endfor
            </svg>
        </div>
    @endforeach
</div>

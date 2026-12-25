{{-- Two lines: perpendicular, crossing at a slant, parallel, or drifting together. --}}
<svg viewBox="0 0 240 130" class="mx-auto w-full max-w-xs" role="img" aria-label="{{ $caption }}" fill="none" stroke-linecap="round">
    @switch($diagram['relation'])
        @case('perpendicular')
            <path d="M136 65V49H120" stroke="#dc2626" stroke-width="2.5"/>
            <path d="M40 65H200M120 8V122" stroke="#1e293b" stroke-width="4"/>
            @break
        @case('crossing')
            <path d="M40 65H200M80 122L160 8" stroke="#1e293b" stroke-width="4"/>
            @break
        @default
            @php
                $drop = $diagram['relation'] === 'parallel' ? 0 : 15;
            @endphp
            @foreach ([50, 120, 190] as $x)
                <path d="M{{ $x }} {{ 35 + $drop * ($x - 20) / 200 }}V{{ 95 - $drop * ($x - 20) / 200 }}" stroke="#dc2626" stroke-width="2" stroke-dasharray="5 5"/>
            @endforeach
            <path d="M20 35L220 {{ 35 + $drop }}M20 95L220 {{ 95 - $drop }}" stroke="#1e293b" stroke-width="4"/>
    @endswitch
</svg>

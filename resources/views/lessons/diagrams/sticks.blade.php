{{-- Figures made of sticks, one shape longer each time, with the number of sticks. --}}
@php
    [$each, $extra] = \App\Support\Diagram::STICKS[$diagram['figure']];
    $bn = fn (int $n): string => \App\Support\BanglaDigits::convert($n);
    $figure = function (int $shapes) use ($diagram): string {
        $path = '';
        for ($i = 0; $i < $shapes; $i++) {
            $x = 4 + 24 * $i;
            $path .= match ($diagram['figure']) {
                // Apart: a small gap between the triangles.
                'triangles' => sprintf('M%d 26h20l-10 -20z', 4 + 26 * $i),
                'joined_squares' => ($i === 0 ? 'M4 4v24' : '').sprintf('M%d 4h24v24h-24', $x),
                // Every second triangle stands on its point.
                default => $i % 2 === 0
                    ? sprintf('M%d 26h24l-12 -21%s', 4 + 12 * $i, $i === 0 ? 'l-12 21' : '')
                    : sprintf('M%d 5h24l-12 21', 4 + 12 * $i),
            };
        }

        return $path;
    };
@endphp
<div class="flex flex-wrap items-end justify-center gap-x-5 gap-y-3" role="img" aria-label="{{ $caption }}">
    @for ($n = 1; $n <= (int) $diagram['figures']; $n++)
        @php
            $width = 8 + ($diagram['figure'] === 'joined_triangles' ? 12 * ($n + 1) : 26 * $n);
        @endphp
        <div aria-hidden="true" class="text-center text-lg font-bold">
            <svg viewBox="0 0 {{ $width }} 32" style="width: {{ round($width * 1.4) }}px" class="mx-auto"><path d="{{ $figure($n) }}" fill="none" stroke="#b45309" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/></svg>
            {{ $bn($each * $n + $extra) }}
        </div>
    @endfor
</div>

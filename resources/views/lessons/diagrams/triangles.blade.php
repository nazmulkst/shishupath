{{-- Triangles drawn to scale (App\Support\Triangle), with their sides or angles written on them. --}}
@php
    $bySides = $diagram['by'] === 'sides';
@endphp
<div class="flex flex-wrap justify-center gap-3" role="img" aria-label="{{ $caption }}">
    @foreach ($diagram['triangles'] as $value)
        @php
            $triangle = \App\Support\Triangle::parse($value, $diagram['by']);
            $corners = $triangle->fit(160, 130, 27);
            [$left, $right, $top] = $corners;
            $middle = [array_sum(array_column($corners, 0)) / 3, array_sum(array_column($corners, 1)) / 3];
            // Labels stand just outside the side or corner they belong to.
            $spots = $bySides
                ? array_map(fn (array $side): array => [($side[0][0] + $side[1][0]) / 2, ($side[0][1] + $side[1][1]) / 2, $side], [[$left, $right], [$left, $top], [$right, $top]])
                : [[$left[0], $left[1] + 13, null], [$right[0], $right[1] + 13, null], [$top[0], $top[1] - 13, null]];
        @endphp
        <svg viewBox="0 0 160 130" class="{{ count($diagram['triangles']) === 1 ? 'w-60' : 'w-32' }} rounded-xl bg-emerald-50" aria-hidden="true" text-anchor="middle" font-size="17" font-weight="700" fill="#064e3b">
            <path d="M{{ implode(' ', $left) }}L{{ implode(' ', $right) }}L{{ implode(' ', $top) }}Z" fill="#6ee7b7" stroke="#047857" stroke-width="3" stroke-linejoin="round"/>
            @foreach ($spots as $i => [$x, $y, $side])
                @php
                    if ($side !== null) {
                        // At a right angle to the side, away from the middle.
                        [$dx, $dy] = [$side[1][1] - $side[0][1], $side[0][0] - $side[1][0]];
                        $away = ($dx * ($x - $middle[0]) + $dy * ($y - $middle[1]) >= 0 ? 14 : -14) / max(0.1, hypot($dx, $dy));
                        [$x, $y] = [$x + $dx * $away, $y + $dy * $away];
                    }
                @endphp
                <text x="{{ round($x, 1) }}" y="{{ round($y + 6, 1) }}">{{ \App\Support\BanglaDigits::convert($triangle->labels[$i]) }}{{ $bySides ? '' : '°' }}</text>
            @endforeach
        </svg>
    @endforeach
</div>

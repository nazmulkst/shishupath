{{-- Every rectangle the dots can make: one for each pair of factors. --}}
<div class="space-y-4" role="img" aria-label="{{ $caption }}">
    @foreach (\App\Support\Factors::pairs((int) $diagram['of']) as [$rows, $columns])
        <div aria-hidden="true">
            <svg viewBox="0 0 {{ $columns * 12 }} {{ $rows * 12 }}" class="mx-auto block" style="width: {{ $columns * 12 }}px; max-width: 100%">
                @for ($r = 0; $r < $rows; $r++)
                    @for ($c = 0; $c < $columns; $c++)
                        <circle cx="{{ $c * 12 + 6 }}" cy="{{ $r * 12 + 6 }}" r="4.5" fill="#f59e0b"/>
                    @endfor
                @endfor
            </svg>
            <p class="mt-1 text-center text-lg font-bold">{{ \App\Support\BanglaDigits::convert($rows.' × '.$columns) }}</p>
        </div>
    @endforeach
</div>

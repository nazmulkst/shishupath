{{-- A sum as written in a notebook. ColumnSum works out every digit. --}}
@php
    $sum = \App\Support\ColumnSum::layout(['op' => $diagram['op'], 'numbers' => $diagram['numbers']]);
    $bn = fn (string $digit): string => \App\Support\BanglaDigits::convert($digit);
    $cell = fn (int $i): string => $i === $sum['point'] ? 'w-3' : 'w-7';
    $lines = [
        ...array_map(fn (array $row, int $i): array => [$row, $i === count($sum['rows']) - 1 ? $sum['operator'] : '', false], $sum['rows'], array_keys($sum['rows'])),
        ...array_map(fn (array $row, int $i): array => [$row, $i === 1 ? '+' : '', $i === 0], $sum['partials'], array_keys($sum['partials'])),
        [$sum['result'], '', true],
    ];
@endphp
<div role="img" aria-label="{{ $sum['label'] }}" class="mx-auto w-fit rounded-xl border-2 border-sky-200 bg-white px-3 py-2 text-2xl font-bold">
    <div aria-hidden="true">
        <div class="flex justify-end text-sm text-rose-600">
            @foreach ($sum['notes'] as $i => $note)
                <span class="{{ $cell($i) }} text-center">{{ $bn($note) }}</span>
            @endforeach
        </div>
        @foreach ($lines as [$row, $sign, $ruled])
            <div class="flex justify-end {{ $ruled ? 'border-t-2 border-slate-700' : '' }}">
                <span class="w-7 text-center text-emerald-700">{{ $sign }}</span>
                @foreach ($row as $i => $digit)
                    <span class="{{ $cell($i) }} text-center">{{ $bn($digit) }}</span>
                @endforeach
            </div>
        @endforeach
    </div>
</div>

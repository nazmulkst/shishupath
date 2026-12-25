{{-- A sum with units in columns. App\Support\Measure works out every number. --}}
@php
    $sum = \App\Support\Measure::layout($diagram);
    $bn = fn (int|string $n): string => \App\Support\BanglaDigits::convert($n);
    $last = count($sum['rows']) - 1;
@endphp
<table class="mx-auto border-collapse text-center text-2xl font-bold" aria-label="{{ $caption }}">
    <tr class="text-sm text-sky-900">
        <td class="w-7"></td>
        @foreach ($sum['units'] as $unit)
            <th scope="col" class="border-2 border-sky-200 bg-sky-100 px-3 py-1">{{ __('lesson.units.'.$unit) }}</th>
        @endforeach
    </tr>
    @if (array_filter($sum['notes']) !== [])
        <tr class="text-sm text-rose-600">
            <td></td>
            @foreach ($sum['notes'] as $note)
                <td class="border-x-2 border-sky-200 bg-white pt-1">{{ $bn($note) }}</td>
            @endforeach
        </tr>
    @endif
    @foreach ($sum['rows'] as $i => $row)
        <tr>
            <td class="text-emerald-700">{{ $i === $last ? $sum['operator'] : '' }}</td>
            @foreach ($row as $amount)
                <td class="border-x-2 border-sky-200 bg-white px-3 py-0.5">{{ $bn($amount) }}</td>
            @endforeach
        </tr>
    @endforeach
    <tr>
        <td></td>
        @foreach ($sum['result'] as $amount)
            <td class="border-2 border-t-slate-700 border-sky-200 bg-emerald-50 px-3 py-1">{{ $bn($amount) }}</td>
        @endforeach
    </tr>
</table>

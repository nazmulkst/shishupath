{{-- A long division as written in a notebook. LongDivision works out every digit. --}}
@php
    $sum = \App\Support\LongDivision::layout($diagram['numbers']);
    $bn = fn (string $digit): string => \App\Support\BanglaDigits::convert($digit);
@endphp
<div role="img" aria-label="{{ $sum['label'] }}" class="mx-auto w-fit rounded-xl border-2 border-sky-200 bg-white px-3 py-2 text-2xl font-bold">
    <table aria-hidden="true" class="border-collapse text-center">
        <tr>
            <td></td>
            <td></td>
            @foreach ($sum['quotient'] as $digit)
                <td class="w-7 text-rose-600">{{ $bn($digit) }}</td>
            @endforeach
        </tr>
        <tr>
            <td class="text-emerald-700">{{ $bn($sum['divisor']) }}</td>
            <td class="px-1">)</td>
            @foreach ($sum['dividend'] as $digit)
                <td class="w-7 border-t-2 border-slate-700">{{ $bn($digit) }}</td>
            @endforeach
        </tr>
        @foreach ($sum['rows'] as $i => $row)
            <tr>
                <td></td>
                <td></td>
                @foreach ($row['digits'] as $place => $digit)
                    @php($ruled = ! $row['product'] && ($digit !== '' || $sum['rows'][$i - 1]['digits'][$place] !== ''))
                    <td class="w-7 {{ $ruled ? 'border-t-2 border-slate-700' : '' }}">{{ $bn($digit) }}</td>
                @endforeach
            </tr>
        @endforeach
    </table>
</div>

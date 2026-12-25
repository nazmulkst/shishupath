{{-- A table with tally marks in fives, and the total. --}}
@php
    $bn = fn (int $n): string => \App\Support\BanglaDigits::convert($n);
@endphp
<table class="mx-auto border-collapse text-center" aria-label="{{ $caption }}">
    <tr class="bg-sky-100 text-sm">
        @foreach ([$diagram['across'], __('lesson.tally.marks'), $diagram['up']] as $heading)
            <th scope="col" class="border-2 border-sky-300 px-2 py-1.5">{{ $heading }}</th>
        @endforeach
    </tr>
    @foreach ($diagram['data'] as $row)
        @php
            $value = (int) $row['value'];
        @endphp
        <tr class="bg-white">
            <th scope="row" class="border-2 border-sky-300 px-2 py-1.5 font-semibold">{{ $row['label'] }}</th>
            <td class="border-2 border-sky-300 px-2 py-1.5">
                <span class="flex flex-wrap gap-2">
                    @for ($left = $value; $left > 0; $left -= 5)
                        @php
                            $strokes = implode('', array_map(fn (int $i): string => 'M'.(4 + 6 * $i).' 2V20', range(0, min(4, $left) - 1)));
                        @endphp
                        <svg viewBox="0 0 26 22" class="h-6 w-7" aria-hidden="true"><path d="{{ $strokes }}{{ $left >= 5 ? 'M1 18L25 4' : '' }}" fill="none" stroke="#1e293b" stroke-width="2" stroke-linecap="round"/></svg>
                    @endfor
                </span>
            </td>
            <td class="border-2 border-sky-300 px-2 py-1.5 text-lg font-bold">{{ $bn($value) }}</td>
        </tr>
    @endforeach
    <tr class="bg-emerald-50 font-bold">
        <th scope="row" colspan="2" class="border-2 border-sky-300 px-2 py-1.5">{{ __('lesson.tally.total') }}</th>
        <td class="border-2 border-sky-300 px-2 py-1.5 text-lg">{{ $bn(array_sum(array_map(intval(...), array_column($diagram['data'], 'value')))) }}</td>
    </tr>
</table>

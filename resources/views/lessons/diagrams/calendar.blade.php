{{-- One month, Sunday first, with an optional day circled. --}}
@php
    $bn = fn (int $n): string => \App\Support\BanglaDigits::convert($n);
    $first = \Carbon\CarbonImmutable::create((int) $diagram['year'], (int) $diagram['month'], 1);
    $cells = array_chunk(array_pad([...array_fill(0, $first->dayOfWeek, null), ...range(1, $first->daysInMonth)], 42, null), 7);
@endphp
<table class="mx-auto w-full max-w-sm table-fixed rounded-xl border-2 border-sky-200 bg-white text-center" aria-label="{{ $caption }}">
    <caption class="pb-1 text-lg font-bold text-sky-900">{{ __('lesson.months')[$first->month] }} {{ $bn($first->year) }}</caption>
    <tr class="bg-sky-100 text-xs">
        @foreach (__('lesson.weekdays') as $weekday)
            <th scope="col" class="py-1.5">{{ $weekday }}</th>
        @endforeach
    </tr>
    @foreach ($cells as $week)
        @continue(array_filter($week) === [])
        <tr>
            @foreach ($week as $day)
                <td class="py-0.5">
                    @if ($day !== null)
                        <span class="inline-block h-8 w-8 leading-7 {{ $day === (int) ($diagram['day'] ?? 0) ? 'rounded-full border-2 border-rose-600 font-bold text-rose-700' : '' }}">{{ $bn($day) }}</span>
                    @endif
                </td>
            @endforeach
        </tr>
    @endforeach
</table>

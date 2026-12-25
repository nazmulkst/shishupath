{{-- How the units of one measure relate: 1 km = 1000 m. --}}
@php
    $bn = \App\Support\BanglaDigits::convert(...);
@endphp
<ul class="mx-auto w-fit space-y-2" aria-label="{{ $caption }}">
    @foreach (\App\Support\Measure::RELATIONS[$diagram['measure']] as [$big, $times, $small])
        <li class="flex items-center gap-2 text-lg font-bold">
            <span class="w-28 rounded-xl bg-emerald-100 px-2 py-1.5 text-center text-emerald-950">{{ $bn(1) }} {{ __('lesson.units.'.$big) }}</span>
            <span>=</span>
            <span class="w-32 rounded-xl bg-amber-100 px-2 py-1.5 text-center text-amber-950">{{ $bn($times) }} {{ __('lesson.units.'.$small) }}</span>
        </li>
    @endforeach
</ul>

{{-- One column per digit, with the place name above it. --}}
@php
    $digits = str_split($diagram['number']);
    $places = array_slice(\App\Support\Diagram::PLACES[$diagram['system']], -count($digits));
@endphp
<table class="mx-auto border-collapse text-center" aria-label="{{ $caption }}">
    <tr>
        @foreach ($places as $place)
            <th scope="col" class="border-2 border-amber-300 bg-amber-100 px-0.5 py-1 text-xs font-semibold text-amber-950">{{ __('lesson.places.'.$place) }}</th>
        @endforeach
    </tr>
    <tr>
        @foreach ($digits as $digit)
            <td class="border-2 border-amber-300 bg-white py-2 text-2xl font-bold">{{ \App\Support\BanglaDigits::convert($digit) }}</td>
        @endforeach
    </tr>
</table>

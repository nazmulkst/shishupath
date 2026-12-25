{{-- A shape on squared paper; each square is 1 square centimetre. --}}
@php
    $columns = strlen($diagram['rows'][0]);
@endphp
<svg viewBox="-1 -1 {{ $columns * 30 + 2 }} {{ count($diagram['rows']) * 30 + 2 }}" style="max-width: {{ $columns * 32 }}px" class="mx-auto w-full" role="img" aria-label="{{ $caption }}">
    @foreach ($diagram['rows'] as $y => $row)
        @foreach (str_split($row) as $x => $filled)
            <rect x="{{ $x * 30 }}" y="{{ $y * 30 }}" width="30" height="30" fill="{{ $filled === '1' ? '#fbbf24' : '#fff' }}" stroke="{{ $filled === '1' ? '#92400e' : '#cbd5e1' }}"/>
        @endforeach
    @endforeach
</svg>

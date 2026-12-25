{{-- A bar graph on squared paper. One square up is "scale". --}}
@php
    $bn = fn (int $n): string => \App\Support\BanglaDigits::convert($n);
    [$data, $scale] = [$diagram['data'], (int) $diagram['scale']];
    $squares = (int) ceil(max(array_map(fn (array $row): int => (int) $row['value'], $data)) / $scale) + 1;
    $floor = 32 + 16 * $squares;
    $slot = 270 / count($data);
    $spoken = implode(', ', array_map(fn (array $row): string => $row['label'].' '.$bn((int) $row['value']), $data));
    $colours = ['#0284c7', '#ea580c', '#65a30d', '#9333ea', '#db2777', '#0d9488'];
@endphp
<svg viewBox="0 0 320 {{ $floor + 44 }}" class="w-full" role="img" aria-label="{{ $caption }}: {{ $spoken }}" text-anchor="middle" font-size="13" fill="#1e293b">
    <text x="8" y="14" text-anchor="start" font-weight="700">{{ $diagram['up'] }}</text>
    @for ($i = 0; $i <= $squares; $i++)
        <path d="M42 {{ $floor - 16 * $i }}H312" stroke="{{ $i === 0 ? '#1e293b' : '#cbd5e1' }}" stroke-width="{{ $i === 0 ? 2 : 1 }}"/>
        <text x="36" y="{{ $floor - 16 * $i + 4.5 }}" text-anchor="end">{{ $bn($i * $scale) }}</text>
    @endfor
    @foreach ($data as $i => $row)
        @php
            $height = 16 * (int) $row['value'] / $scale;
        @endphp
        <rect x="{{ round(42 + $slot * ($i + 0.22), 1) }}" y="{{ round($floor - $height, 1) }}" width="{{ round($slot * 0.56, 1) }}" height="{{ round($height, 1) }}" fill="{{ $colours[$i] }}"/>
        <text x="{{ round(42 + $slot * ($i + 0.5), 1) }}" y="{{ $floor + 17 }}">{{ $row['label'] }}</text>
    @endforeach
    <path d="M42 24V{{ $floor }}" stroke="#1e293b" stroke-width="2"/>
    <text x="177" y="{{ $floor + 38 }}" font-weight="700">{{ $diagram['across'] }}</text>
</svg>

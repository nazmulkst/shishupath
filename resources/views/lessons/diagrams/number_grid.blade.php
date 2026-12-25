{{-- Numbers from 1 in rows of ten, with the multiples or the primes marked. --}}
@php
    $marked = fn (int $n): bool => $diagram['marked'] === 'primes'
        ? \App\Support\Factors::isPrime($n)
        : $n % (int) $diagram['multiples_of'] === 0;
@endphp
<div class="mx-auto grid max-w-sm grid-cols-10 gap-0.5 text-center text-sm" role="img" aria-label="{{ $caption }}">
    @for ($n = 1; $n <= (int) $diagram['last']; $n++)
        <span aria-hidden="true" class="rounded py-1 {{ $marked($n) ? 'bg-emerald-600 font-bold text-white' : 'bg-slate-100 text-slate-600' }}">{{ \App\Support\BanglaDigits::convert($n) }}</span>
    @endfor
</div>

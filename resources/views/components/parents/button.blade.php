@props(['danger' => false])
<button type="submit" {{ $attributes->class(['inline-flex min-h-12 w-full items-center justify-center rounded-2xl px-6 font-bold text-white focus-visible:outline-4 focus-visible:outline-amber-400', 'bg-red-700' => $danger, 'bg-emerald-700' => ! $danger]) }}>{{ $slot }}</button>

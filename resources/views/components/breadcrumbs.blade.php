@props(['items'])
<nav aria-label="{{ __('public.breadcrumb') }}" class="mb-4 text-base">
    <ol class="flex flex-wrap items-center gap-x-2">
        @foreach ($items as $label => $url)
            <li class="flex items-center gap-2">
                @if ($url)
                    <a href="{{ $url }}" class="inline-flex min-h-12 min-w-12 items-center font-semibold text-emerald-800 underline underline-offset-4 focus-visible:outline-4 focus-visible:outline-amber-400">{{ $label }}</a>
                    <span aria-hidden="true">›</span>
                @else
                    <span aria-current="page" class="text-slate-600">{{ $label }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>

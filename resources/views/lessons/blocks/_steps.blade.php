<ol class="space-y-3">
    @foreach ($steps as $step)
        <li class="flex gap-3">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-emerald-600 font-bold text-white">{{ \App\Support\BanglaDigits::convert($loop->iteration) }}</span>
            <div>
                <p>@math($step['text'])</p>
                @if (! empty($step['math']))
                    <p class="mt-1 inline-block rounded-lg bg-white px-3 py-1 text-lg font-bold tracking-wide text-slate-900">@math($step['math'])</p>
                @endif
            </div>
        </li>
    @endforeach
</ol>

@if (\App\Support\Google\GoogleSignIn::isConfigured())
    <p class="my-4 text-center text-slate-600">{{ __('parents.google.or') }}</p>
    <a href="{{ route('google.redirect') }}" class="flex min-h-12 w-full items-center justify-center rounded-2xl border-2 border-slate-400 bg-white px-6 font-bold focus-visible:outline-4 focus-visible:outline-amber-400">{{ __('parents.google.button') }}</a>
@endif

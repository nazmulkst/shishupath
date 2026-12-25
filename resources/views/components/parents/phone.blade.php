@props(['label'])
@if (\App\Support\Sms\Sms::isConfigured())
    @unless (\App\Support\Google\GoogleSignIn::isConfigured())
        <p class="my-4 text-center text-slate-600">{{ __('parents.google.or') }}</p>
    @endunless
    <a href="{{ route('phone.create') }}" class="mt-3 flex min-h-12 w-full items-center justify-center rounded-2xl border-2 border-slate-400 bg-white px-6 font-bold focus-visible:outline-4 focus-visible:outline-amber-400">{{ $label }}</a>
@endif

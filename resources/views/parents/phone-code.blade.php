<x-parents.page :title="__('parents.phone_code.code_title')">
    <p class="mt-3">{{ __('parents.phone_code.code_intro') }}</p>
    <p class="mt-2 text-xl font-bold">{{ $shown }}</p>
    <form method="post" action="{{ route('phone.code') }}" class="mt-6 space-y-5">
        @csrf
        <x-parents.field name="code" :label="__('parents.fields.code')" :help="__('parents.phone_code.code_help')" autocomplete="one-time-code" inputmode="numeric" maxlength="12" class="text-2xl tracking-widest" />
        <x-parents.check name="remember" :checked="(bool) old('remember')">{{ __('parents.login.remember') }}</x-parents.check>
        <x-parents.button>{{ __('parents.phone_code.verify') }}</x-parents.button>
    </form>
    <form method="post" action="{{ route('phone.send') }}" class="mt-6">
        @csrf
        <input type="hidden" name="phone" value="{{ $phone }}">
        <button type="submit" class="inline-flex min-h-12 items-center font-semibold text-emerald-800 underline">{{ __('parents.phone_code.resend') }}</button>
    </form>
    <p><x-parents.link href="{{ route('phone.create') }}">{{ __('parents.phone_code.other_number') }}</x-parents.link></p>
</x-parents.page>

<x-parents.page :title="__('parents.phone_login.title')">
    <form method="post" action="{{ route('login.phone') }}" class="mt-6 space-y-5">
        @csrf
        <x-parents.field name="phone" type="tel" :label="__('parents.fields.phone')" autocomplete="username" inputmode="tel" maxlength="20" />
        <x-parents.field name="password" type="password" :label="__('parents.fields.password')" autocomplete="current-password" />
        <x-parents.check name="remember" :checked="(bool) old('remember')">{{ __('parents.login.remember') }}</x-parents.check>
        <x-parents.button>{{ __('parents.login.submit') }}</x-parents.button>
    </form>
    <p class="mt-6">{{ __('parents.phone_login.forgot') }}</p>
    @if (\App\Support\Sms\Sms::isConfigured())
        <p><x-parents.link href="{{ route('phone.create') }}">{{ __('parents.login.with_phone_code') }}</x-parents.link></p>
    @endif
    <p><x-parents.link href="{{ route('login') }}">{{ __('parents.back') }}</x-parents.link></p>
</x-parents.page>

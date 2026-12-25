<x-parents.page :title="__('parents.login.title')">
    <form method="post" action="{{ route('login') }}" class="mt-6 space-y-5">
        @csrf
        <x-parents.field name="email" type="email" :label="__('parents.fields.email')" autocomplete="username" maxlength="255" />
        <x-parents.field name="password" type="password" :label="__('parents.fields.password')" autocomplete="current-password" />
        <x-parents.check name="remember" :checked="(bool) old('remember')">{{ __('parents.login.remember') }}</x-parents.check>
        <x-parents.button>{{ __('parents.login.submit') }}</x-parents.button>
    </form>
    <x-parents.google />
    <x-parents.phone :label="__('parents.login.with_phone_code')" />
    <p class="mt-6"><x-parents.link href="{{ route('password.request') }}">{{ __('parents.login.forgot') }}</x-parents.link></p>
    @if (\App\Support\Sms\Sms::isConfigured())
        <p><x-parents.link href="{{ route('login.phone') }}">{{ __('parents.login.with_phone_password') }}</x-parents.link></p>
    @endif
    <p>{{ __('parents.login.no_account') }} <x-parents.link href="{{ route('register') }}">{{ __('parents.register.submit') }}</x-parents.link></p>
</x-parents.page>

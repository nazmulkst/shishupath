<x-parents.page :title="__('parents.register.title')">
    <p class="mt-3">{{ __('parents.register.intro') }}</p>
    <form method="post" action="{{ route('register') }}" class="mt-6 space-y-5">
        @csrf
        <x-parents.field name="email" type="email" :label="__('parents.fields.email')" autocomplete="username" maxlength="255" />
        <x-parents.field name="password" type="password" :label="__('parents.fields.password')" :help="__('parents.fields.password_help')" autocomplete="new-password" minlength="10" maxlength="72" />
        <x-parents.field name="password_confirmation" type="password" :label="__('parents.fields.password_confirmation')" autocomplete="new-password" minlength="10" maxlength="72" />
        <p class="text-base">{{ __('parents.register.privacy_note') }} <x-parents.link href="{{ route('privacy') }}">{{ __('parents.privacy') }}</x-parents.link></p>
        <x-parents.button>{{ __('parents.register.submit') }}</x-parents.button>
    </form>
    <x-parents.google />
    <x-parents.phone :label="__('parents.register.with_phone')" />
    <p class="mt-6">{{ __('parents.register.have_account') }} <x-parents.link href="{{ route('login') }}">{{ __('parents.login.submit') }}</x-parents.link></p>
</x-parents.page>

<x-parents.page :title="__('parents.phone_code.title')">
    <p class="mt-3">{{ __('parents.phone_code.intro') }}</p>
    <form method="post" action="{{ route('phone.send') }}" class="mt-6 space-y-5">
        @csrf
        <x-parents.field name="phone" type="tel" :label="__('parents.fields.phone')" :help="__('parents.fields.phone_help')" autocomplete="tel-national" inputmode="tel" maxlength="20" />
        <p class="text-base">{{ __('parents.register.privacy_note') }} <x-parents.link href="{{ route('privacy') }}">{{ __('parents.privacy') }}</x-parents.link></p>
        <x-parents.button>{{ __('parents.phone_code.submit') }}</x-parents.button>
    </form>
    <p class="mt-6"><x-parents.link href="{{ route('login.phone') }}">{{ __('parents.login.with_phone_password') }}</x-parents.link></p>
    <p><x-parents.link href="{{ route('login') }}">{{ __('parents.back') }}</x-parents.link></p>
</x-parents.page>

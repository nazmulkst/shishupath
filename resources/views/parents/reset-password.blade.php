<x-parents.page :title="__('parents.reset.title')">
    <form method="post" action="{{ route('password.update') }}" class="mt-6 space-y-5">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        <x-parents.field name="email" type="email" :label="__('parents.fields.email')" autocomplete="username" maxlength="255" />
        <x-parents.field name="password" type="password" :label="__('parents.fields.new_password')" :help="__('parents.fields.password_help')" autocomplete="new-password" minlength="10" maxlength="72" />
        <x-parents.field name="password_confirmation" type="password" :label="__('parents.fields.password_confirmation')" autocomplete="new-password" minlength="10" maxlength="72" />
        <x-parents.button>{{ __('parents.reset.submit') }}</x-parents.button>
    </form>
    <p class="mt-6"><x-parents.link href="{{ route('password.request') }}">{{ __('parents.forgot.title') }}</x-parents.link></p>
</x-parents.page>

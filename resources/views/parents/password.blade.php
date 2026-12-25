<x-parents.page :title="__('parents.password.title')">
    <p class="mt-3">{{ __('parents.password.intro') }}</p>
    <form method="post" action="{{ route('parent.password') }}" class="mt-6 space-y-5">
        @csrf
        @method('put')
        @if ($needsCurrent)
            <x-parents.field name="current_password" type="password" :label="__('parents.fields.current_password')" autocomplete="current-password" />
        @endif
        <x-parents.field name="password" type="password" :label="__('parents.fields.new_password')" :help="__('parents.fields.password_help')" autocomplete="new-password" minlength="10" maxlength="72" />
        <x-parents.field name="password_confirmation" type="password" :label="__('parents.fields.password_confirmation')" autocomplete="new-password" minlength="10" maxlength="72" />
        <x-parents.button>{{ __('parents.save') }}</x-parents.button>
    </form>
    <p class="mt-6"><x-parents.link href="{{ route('parent.home') }}">{{ __('parents.back') }}</x-parents.link></p>
</x-parents.page>

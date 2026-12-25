<x-parents.page :title="__('parents.forgot.title')">
    <p class="mt-3">{{ __('parents.forgot.intro') }}</p>
    <form method="post" action="{{ route('password.email') }}" class="mt-6 space-y-5">
        @csrf
        <x-parents.field name="email" type="email" :label="__('parents.fields.email')" autocomplete="username" maxlength="255" />
        <x-parents.button>{{ __('parents.forgot.submit') }}</x-parents.button>
    </form>
    <p class="mt-6"><x-parents.link href="{{ route('parent.home') }}">{{ __('parents.back') }}</x-parents.link></p>
</x-parents.page>

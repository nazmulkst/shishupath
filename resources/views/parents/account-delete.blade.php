<x-parents.page :title="__('parents.account.delete_title')">
    <p class="mt-3">{{ __('parents.account.delete_text') }}</p>
    <form method="post" action="{{ route('parent.destroy') }}" class="mt-6 space-y-5">
        @csrf
        @method('delete')
        @if ($hasPassword)
            <x-parents.field name="password" type="password" :label="__('parents.account.delete_password')" autocomplete="current-password" />
        @endif
        <x-parents.check name="confirm" required>{{ __('parents.account.delete_confirm') }}</x-parents.check>
        <x-parents.button danger>{{ __('parents.account.delete_submit') }}</x-parents.button>
    </form>
    <p class="mt-6"><x-parents.link href="{{ route('parent.home') }}">{{ __('parents.back') }}</x-parents.link></p>
</x-parents.page>

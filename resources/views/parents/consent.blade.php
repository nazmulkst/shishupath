<x-parents.page :title="__('parents.consent.title')">
    <p class="mt-3">{{ __('parents.consent.intro') }}</p>
    <ul class="mt-3 list-disc space-y-1 pl-6">
        @foreach (__('parents.consent.items') as $item)
            <li>{{ $item }}</li>
        @endforeach
    </ul>
    <p class="mt-3">{{ __('parents.consent.not') }}</p>
    <p class="mt-3">{{ __('parents.consent.withdraw_any_time') }}</p>
    <p><x-parents.link href="{{ route('privacy') }}">{{ __('parents.privacy') }}</x-parents.link></p>

    @if ($given)
        <p class="mt-4 rounded-2xl border-2 border-emerald-300 bg-emerald-50 p-4 font-bold">{{ __('parents.consent.given') }}</p>
        <h2 class="mt-10 text-xl font-bold">{{ __('parents.consent.withdraw_title') }}</h2>
        <form method="post" action="{{ route('parent.consent') }}" class="mt-3 space-y-4">
            @csrf
            @method('delete')
            <x-parents.check name="confirm" required>{{ __('parents.consent.withdraw_confirm') }}</x-parents.check>
            <x-parents.button danger>{{ __('parents.consent.withdraw_submit') }}</x-parents.button>
        </form>
    @else
        <form method="post" action="{{ route('parent.consent') }}" class="mt-4 space-y-4">
            @csrf
            <x-parents.check name="agree" required>{{ __('parents.consent.agree') }}</x-parents.check>
            <x-parents.button>{{ __('parents.consent.submit') }}</x-parents.button>
        </form>
    @endif
    <p class="mt-6"><x-parents.link href="{{ route('parent.home') }}">{{ __('parents.back') }}</x-parents.link></p>
</x-parents.page>

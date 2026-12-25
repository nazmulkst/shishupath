<x-parents.page :title="__('parents.verify.title')">
    <p class="mt-3">{{ __('parents.verify.intro') }}</p>
    <p class="mt-2 font-bold break-all">{{ $email }}</p>
    <p class="mt-3">{{ __('parents.verify.help') }}</p>
    <form method="post" action="{{ route('verification.send') }}" class="mt-6">
        @csrf
        <x-parents.button>{{ __('parents.verify.submit') }}</x-parents.button>
    </form>
    <div class="mt-6 flex flex-wrap gap-x-6">
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="inline-flex min-h-12 items-center font-semibold text-emerald-800 underline">{{ __('parents.login.logout') }}</button>
        </form>
        <x-parents.link href="{{ route('parent.delete') }}">{{ __('parents.home.delete') }}</x-parents.link>
    </div>
</x-parents.page>

<x-parents.page :title="__('parents.home.title')">
    <section class="mt-6" aria-labelledby="children-heading">
        <h2 id="children-heading" class="text-xl font-bold">{{ __('parents.home.children') }}</h2>
        @if ($children->isEmpty())
            <p class="mt-3">{{ __('parents.home.empty') }}</p>
        @else
            <ul class="mt-3 space-y-3">
                @foreach ($children as $child)
                    <li class="flex items-center gap-4 rounded-3xl border-2 border-emerald-300 bg-white p-4">
                        <x-avatar :avatar="$child->avatar" />
                        <div class="min-w-0">
                            <p class="text-xl font-bold break-words">{{ $child->nickname }}</p>
                            <p>{{ $child->schoolClass?->name }}</p>
                            <p class="flex flex-wrap gap-x-6">
                                <x-parents.link href="{{ route('children.edit', $child) }}" :aria-label="__('parents.home.edit_label', ['name' => $child->nickname])">{{ __('parents.home.edit') }}</x-parents.link>
                                <x-parents.link href="{{ route('children.delete', $child) }}" :aria-label="__('parents.home.delete_label', ['name' => $child->nickname])">{{ __('parents.home.remove') }}</x-parents.link>
                            </p>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        @if ($canAddMore)
            <a href="{{ route('children.create') }}" class="mt-4 flex min-h-12 items-center justify-center rounded-2xl bg-emerald-700 px-6 font-bold text-white focus-visible:outline-4 focus-visible:outline-amber-400">{{ __('parents.home.add') }}</a>
        @else
            <p class="mt-4">{{ __('parents.children.limit') }}</p>
        @endif
    </section>

    <section class="mt-10" aria-labelledby="account-heading">
        <h2 id="account-heading" class="text-xl font-bold">{{ __('parents.home.settings') }}</h2>
        <p class="mt-1 break-all">{{ $email }}</p>
        <ul class="mt-2">
            <li><x-parents.link href="{{ route('parent.consent') }}">{{ __('parents.home.consent') }}</x-parents.link></li>
            <li><x-parents.link href="{{ route('password.request') }}">{{ __('parents.home.password') }}</x-parents.link></li>
            <li><x-parents.link href="{{ route('parent.delete') }}">{{ __('parents.home.delete') }}</x-parents.link></li>
        </ul>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="inline-flex min-h-12 items-center font-semibold text-emerald-800 underline">{{ __('parents.login.logout') }}</button>
        </form>
    </section>
</x-parents.page>

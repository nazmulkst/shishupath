<x-parents.page :title="__('parents.children.delete_title', ['name' => $child->nickname])">
    <x-avatar :avatar="$child->avatar" class="mt-6 h-24 w-24" />
    <p class="mt-3">{{ __('parents.children.delete_text') }}</p>
    <form method="post" action="{{ route('children.destroy', $child) }}" class="mt-6">
        @csrf
        @method('delete')
        <x-parents.button danger>{{ __('parents.children.delete_submit') }}</x-parents.button>
    </form>
    <p class="mt-6"><x-parents.link href="{{ route('parent.home') }}">{{ __('parents.back') }}</x-parents.link></p>
</x-parents.page>

<x-parents.page :title="$child->exists ? __('parents.children.edit_title') : __('parents.children.create_title')">
    <form method="post" action="{{ $child->exists ? route('children.update', $child) : route('children.store') }}" class="mt-6 space-y-6">
        @csrf
        @if ($child->exists) @method('put') @endif
        <x-parents.field name="nickname" :label="__('parents.children.nickname')" :help="__('parents.children.nickname_help')" :value="$child->nickname" maxlength="20" autocomplete="off" />

        <fieldset>
            <legend class="font-bold">{{ __('parents.children.avatar') }}</legend>
            <div class="mt-2 grid grid-cols-3 gap-3">
                @foreach (\App\Enums\Avatar::cases() as $avatar)
                    <label class="flex flex-col items-center rounded-2xl border-4 border-slate-200 bg-white p-2 has-checked:border-emerald-600 has-focus-visible:outline-4 has-focus-visible:outline-amber-400">
                        <input type="radio" name="avatar" value="{{ $avatar->value }}" required class="h-5 w-5 accent-emerald-700" @checked(old('avatar', $child->avatar?->value) === $avatar->value)>
                        <x-avatar :avatar="$avatar" class="mt-1 h-16 w-16" />
                        <span class="text-base">{{ $avatar->label() }}</span>
                    </label>
                @endforeach
            </div>
            <x-parents.error name="avatar" />
        </fieldset>

        <div>
            <label for="class_id" class="font-bold">{{ __('parents.children.class') }}</label>
            <select id="class_id" name="class_id" required class="mt-1 block min-h-12 w-full rounded-xl border-2 border-slate-400 bg-white px-4 focus-visible:outline-4 focus-visible:outline-amber-400">
                @foreach ($classes as $class)
                    <option value="{{ $class->id }}" @selected((string) old('class_id', $child->class_id) === (string) $class->id)>{{ $class->name }}</option>
                @endforeach
            </select>
            <x-parents.error name="class_id" />
        </div>
        <x-parents.button>{{ __('parents.save') }}</x-parents.button>
    </form>
    <p class="mt-6"><x-parents.link href="{{ route('parent.home') }}">{{ __('parents.back') }}</x-parents.link></p>
</x-parents.page>

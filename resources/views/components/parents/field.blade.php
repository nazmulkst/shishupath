@props(['name', 'label', 'type' => 'text', 'help' => null, 'value' => null])
@php
    $describedBy = trim(($help ? "{$name}-help " : '').($errors->has($name) ? "{$name}-error" : ''));
@endphp
<div>
    <label for="{{ $name }}" class="font-bold">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $type === 'password' ? '' : old($name, $value) }}" required
        @if ($describedBy) aria-describedby="{{ $describedBy }}" @endif
        @error($name) aria-invalid="true" @enderror
        {{ $attributes->merge(['class' => 'mt-1 block min-h-12 w-full rounded-xl border-2 border-slate-400 bg-white px-4 focus-visible:outline-4 focus-visible:outline-amber-400 aria-invalid:border-red-600']) }}>
    @if ($help)<p id="{{ $name }}-help" class="mt-1 text-base text-slate-600">{{ $help }}</p>@endif
    <x-parents.error :name="$name" />
</div>

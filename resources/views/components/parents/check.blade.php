@props(['name'])
<div>
    <label class="flex min-h-12 items-start gap-3 py-2">
        <input type="checkbox" name="{{ $name }}" value="1" {{ $attributes->merge(['class' => 'mt-1 h-6 w-6 shrink-0 accent-emerald-700']) }}>
        <span>{{ $slot }}</span>
    </label>
    <x-parents.error :name="$name" />
</div>

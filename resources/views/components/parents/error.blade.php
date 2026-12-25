@props(['name'])
@error($name)<p id="{{ $name }}-error" class="mt-1 text-base font-semibold text-red-700">{{ $message }}</p>@enderror

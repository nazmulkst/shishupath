@props(['title'])
{{-- Parents' pages: never indexed, status and errors on top. --}}
<x-layouts.public :title="$title" :noindex="true">
    <h1 class="text-2xl font-bold text-emerald-800">{{ $title }}</h1>
    @if (session('status'))
        <p role="status" class="mt-4 rounded-2xl border-2 border-emerald-300 bg-emerald-50 p-4">{{ session('status') }}</p>
    @endif
    @if ($errors->any())
        <p role="alert" class="mt-4 rounded-2xl border-2 border-red-300 bg-red-50 p-4 text-red-900">{{ $errors->first('limit') ?: ($errors->first('google') ?: __('parents.check_form')) }}</p>
    @endif
    {{ $slot }}
</x-layouts.public>

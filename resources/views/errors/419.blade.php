<x-layouts.public :title="__('public.expired_title')" :noindex="true">
    <div class="mt-10 flex flex-col items-center gap-4 text-center">
        <x-baghu mood="thinking" class="h-28 w-28" />
        <h1 class="text-3xl font-bold text-emerald-800">{{ __('public.expired_title') }}</h1>
        <p>{{ __('public.expired_text') }}</p>
        <a href="{{ url()->previous(route('home')) }}" class="inline-flex min-h-12 items-center rounded-2xl bg-emerald-600 px-6 font-bold text-white">{{ __('parents.back') }}</a>
    </div>
</x-layouts.public>

<x-layouts.public :title="__('privacy.title')" :description="__('privacy.description')">
    <h1 class="text-3xl font-bold text-emerald-800">{{ __('privacy.title') }}</h1>
    @foreach (__('privacy.sections') as $section)
        <h2 class="mt-8 text-xl font-bold">{{ $section['heading'] }}</h2>
        <ul class="mt-2 list-disc space-y-2 pl-6">
            @foreach ($section['items'] as $item)
                <li>{{ $item }}</li>
            @endforeach
        </ul>
    @endforeach
</x-layouts.public>

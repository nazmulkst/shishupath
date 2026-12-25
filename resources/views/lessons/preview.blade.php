<x-layouts.public :title="__('admin.lessons.preview').': '.$lesson->title" :noindex="true">
    <x-slot:banner>
        <p class="bg-amber-300 px-4 py-3 text-center font-semibold text-amber-950">{{ __('admin.lessons.preview_banner') }}</p>
    </x-slot:banner>
    <x-item-symbols />
    <h1 class="mb-6 text-3xl font-bold text-emerald-800">{{ $lesson->title }}</h1>
    <div class="space-y-6">
        @foreach ($blocks as $block)
            @include('lessons.blocks.'.$block['type'], ['content' => $block['content'], 'blockIndex' => $loop->index])
        @endforeach
    </div>
</x-layouts.public>

{{-- A row of shapes that follows a pattern. --}}
<div class="flex flex-wrap justify-center gap-1" role="img" aria-label="{{ $caption }}">
    @foreach ($diagram['shapes'] as $shape)
        <svg viewBox="0 0 24 24" class="h-7 w-7" aria-hidden="true">@include('lessons.diagrams._shape')</svg>
    @endforeach
</div>

<x-parents.page :title="$version->title">
    @php($digits = fn (int $n): string => \App\Support\BanglaDigits::convert($n))
    <p class="mt-3">{{ __('parents.progress.attempt_intro', ['name' => $child->nickname]) }}</p>
    <p class="mt-2 text-2xl font-bold">{{ __('lesson.quiz.score', ['right' => $digits($score['right']), 'total' => $digits($score['total'])]) }}
        <span class="text-amber-500" role="img" aria-label="{{ __('lesson.quiz.stars', ['stars' => $digits($score['stars']), 'max' => $digits(\App\Support\QuizScore::MAX_STARS)]) }}">{{ str_repeat('★', $score['stars']) }}</span></p>
    <ol class="mt-4 space-y-3">
        @foreach ($questions as $qi => $question)
            @php($result = $score['results'][$qi])
            <li class="space-y-2 rounded-2xl border-2 {{ $result['correct'] ? 'border-emerald-300' : 'border-rose-200' }} bg-white p-4">
                <p class="font-bold">{{ $digits($qi + 1) }}. @math($question['prompt'])</p>
                <p class="{{ $result['correct'] ? 'text-emerald-800' : 'text-rose-800' }} font-bold">{{ $result['correct'] ? '✔ '.__('lesson.practice.right') : '✗ '.__('lesson.practice.wrong') }}</p>
                <p>@math(__('parents.progress.child_answer', ['answer' => $result['given']]))</p>
                @if (! $result['correct'])
                    <p class="font-bold">@math(__('lesson.quiz.right_answer', ['answer' => $result['answer']]))</p>
                @endif
                <p class="rounded-xl bg-sky-50 p-3">@math($question['explain'])</p>
            </li>
        @endforeach
    </ol>
    <p class="mt-6"><x-parents.link href="{{ route('children.progress', $child) }}">{{ __('parents.back') }}</x-parents.link></p>
</x-parents.page>

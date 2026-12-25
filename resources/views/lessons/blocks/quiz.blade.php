{{--
    Chapter quiz. Unlike practice, the form holds no answers, feedback or
    explanations: the server scores it (App\Support\QuizState), and only the
    result shows them. Needs no script and stores nothing.
--}}
@php($digits = fn (int $n): string => \App\Support\BanglaDigits::convert($n))
@if ($quiz['score'] === null)
    @component('lessons.blocks._card', ['type' => 'quiz', 'content' => []])
        <p>{{ __('lesson.quiz.intro', ['total' => $digits(count($content['questions']))]) }}</p>
        @if ($quiz['problems'] !== [])
            <div role="alert" class="rounded-xl border-2 border-amber-300 bg-amber-50 p-3 text-amber-950">
                <p class="font-bold">{{ __('lesson.quiz.gaps') }}</p>
                <ul class="flex flex-wrap gap-2">
                    @foreach ($quiz['problems'] as $index => $problem)
                        <li><a href="#q{{ $index }}" class="inline-flex min-h-12 min-w-12 items-center justify-center font-bold underline underline-offset-4">{{ __('lesson.quiz.question', ['n' => $digits($index + 1)]) }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif
        <form method="post" action="{{ $quiz['action'] }}" class="space-y-5">
            @if ($quiz['csrf'])
                @csrf
            @endif
            @isset($progress)
                {{-- Filled by progress.js; kept when gaps send the form back. --}}
                <input type="hidden" name="attempt" value="{{ $attempt ?? '' }}">
            @endisset
            @if ($quiz['version'] !== null)
                <input type="hidden" name="version" value="{{ $quiz['version'] }}">
            @endif
            @foreach ($content['questions'] as $qi => $question)
                @php($problem = $quiz['problems'][$qi] ?? null)
                <div id="q{{ $qi }}" class="scroll-mt-4 space-y-3 rounded-2xl border-2 {{ $problem ? 'border-amber-400' : 'border-sky-100' }} bg-white p-4">
                    @if ($question['kind'] === 'choice')
                        <fieldset class="space-y-2" @if ($problem) aria-describedby="p{{ $qi }}" @endif>
                            <legend class="mb-2 font-bold">{{ $digits($qi + 1) }}. @math($question['prompt'])</legend>
                            @foreach ($question['options'] as $oi => $option)
                                <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border-2 border-slate-200 p-3 has-checked:border-sky-500 has-checked:bg-sky-50">
                                    <input type="radio" name="answers[{{ $qi }}]" value="{{ $oi }}" required class="h-6 w-6 shrink-0 accent-sky-600" @checked(($quiz['answers'][$qi] ?? null) === (string) $oi)>
                                    <span>@math($option['text'])</span>
                                </label>
                            @endforeach
                        </fieldset>
                    @else
                        <label for="a{{ $qi }}" class="block font-bold">{{ $digits($qi + 1) }}. @math($question['prompt'])</label>
                        <input type="text" id="a{{ $qi }}" name="answers[{{ $qi }}]" value="{{ $quiz['answers'][$qi] ?? '' }}" required
                               inputmode="decimal" maxlength="12" autocomplete="off" @if ($problem) aria-invalid="true" aria-describedby="p{{ $qi }}" @endif
                               class="h-12 w-40 rounded-xl border-2 border-slate-300 px-3 text-2xl focus:border-emerald-500 focus:outline-none">
                    @endif
                    @if ($problem)
                        <p id="p{{ $qi }}" class="font-semibold text-amber-900">{{ $problem === 'invalid' ? __('lesson.practice.not_number') : __('lesson.quiz.missing') }}</p>
                    @endif
                </div>
            @endforeach
            <button type="submit" class="min-h-14 w-full rounded-full bg-emerald-600 px-6 text-xl font-bold text-white focus-visible:outline-4 focus-visible:outline-amber-400">{{ __('lesson.quiz.send') }}</button>
        </form>
    @endcomponent
@else
    @php($score = $quiz['score'])
    <section class="rounded-3xl border-2 border-amber-300 bg-white p-5 text-center shadow-sm" data-score
        @if (isset($progress) && ($attempt ?? null) !== null)
            data-progress-attempt="{{ json_encode(['attempt' => $attempt, ...$progress, 'answers' => array_values($quiz['answers']), 'stars' => $score['stars']]) }}"
        @endif>
        <h2 class="text-xl font-bold text-emerald-800">{{ __('lesson.quiz.result') }}</h2>
        <p class="mt-2 text-5xl text-amber-500" role="img" aria-label="{{ __('lesson.quiz.stars', ['stars' => $digits($score['stars']), 'max' => $digits(\App\Support\QuizScore::MAX_STARS)]) }}">{{ str_repeat('★', $score['stars']) }}<span class="text-slate-300">{{ str_repeat('★', \App\Support\QuizScore::MAX_STARS - $score['stars']) }}</span></p>
        <p class="mt-2 text-2xl font-bold">{{ __('lesson.quiz.score', ['right' => $digits($score['right']), 'total' => $digits($score['total'])]) }}</p>
        <div class="mt-4 flex items-center gap-3 rounded-2xl bg-amber-100 p-4 text-left">
            <x-baghu />
            <p class="font-semibold text-amber-900">{{ __('lesson.quiz.praise.'.$score['stars']) }}</p>
        </div>
    </section>
    <section class="space-y-4">
        <h2 class="text-xl font-bold text-emerald-800">{{ __('lesson.quiz.review') }}</h2>
        @foreach ($content['questions'] as $qi => $question)
            @php($result = $score['results'][$qi])
            <div data-result="{{ $result['correct'] ? 'right' : 'wrong' }}" class="space-y-2 rounded-2xl border-2 {{ $result['correct'] ? 'border-emerald-300' : 'border-rose-200' }} bg-white p-4">
                <h3 class="font-bold">{{ $digits($qi + 1) }}. @math($question['prompt'])</h3>
                <p class="{{ $result['correct'] ? 'text-emerald-800' : 'text-rose-800' }} font-bold">{{ $result['correct'] ? '✔ '.__('lesson.practice.right') : '✗ '.__('lesson.practice.wrong') }}</p>
                <p>@math(__('lesson.quiz.given', ['answer' => $result['given']]))</p>
                @if ($result['feedback'] !== null)
                    <p>@math($result['feedback'])</p>
                @endif
                <div class="rounded-xl bg-sky-50 p-3">
                    @if (! $result['correct'])
                        <p class="font-bold">@math(__('lesson.quiz.right_answer', ['answer' => $result['answer']]))</p>
                    @endif
                    <p>@math($question['explain'])</p>
                </div>
            </div>
        @endforeach
    </section>
    <nav class="grid gap-3 sm:grid-cols-2" aria-label="{{ __('lesson.quiz.after') }}">
        <a href="{{ $quiz['action'] }}" class="flex min-h-12 items-center justify-center rounded-2xl border-2 border-emerald-300 bg-white p-3 font-bold text-emerald-800 focus-visible:outline-4 focus-visible:outline-amber-400">{{ __('lesson.quiz.again') }}</a>
        @if ($quiz['back'] !== null)
            <a href="{{ $quiz['back'] }}" class="flex min-h-12 items-center justify-center rounded-2xl bg-emerald-600 p-3 font-bold text-white focus-visible:outline-4 focus-visible:outline-amber-400">{{ __('public.back_to_chapter') }}</a>
        @endif
    </nav>
@endif

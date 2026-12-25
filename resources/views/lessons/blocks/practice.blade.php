{{--
    Practice questions. All feedback is in the page, hidden; practice.js
    shows the matching one at once. Without the script the form posts and
    the server shows the same feedback (App\Support\PracticeState).
--}}
@php
    $practice ??= ['action' => url()->current(), 'csrf' => false, 'key' => null, 'answer' => null, 'tries' => 0, 'result' => null];
@endphp
@component('lessons.blocks._card', ['type' => 'practice', 'content' => []])
    @once
        @vite('resources/js/practice.js')
    @endonce
    @foreach ($content['questions'] ?? [] as $qi => $question)
        @php
            $key = 'b'.$blockIndex.'-q'.$qi;
            $mine = $practice['key'] === $key ? $practice : null;
            $show = $mine['result']['show'] ?? null;
            $tries = $mine['tries'] ?? 0;
            $isChoice = $question['kind'] === 'choice';
            $correctIndex = $isChoice ? collect($question['options'])->search(fn ($o) => $o['correct'] === true) : null;
            $number = fn (string $value) => \App\Support\BanglaDigits::convert($value);
        @endphp
        <form method="post" action="{{ $practice['action'] }}#q-{{ $key }}" id="q-{{ $key }}" novalidate
              data-practice data-kind="{{ $question['kind'] }}"
              @if ($isChoice) data-correct="{{ $correctIndex }}" @else data-answer="{{ $question['answer'] }}" @endif
              class="scroll-mt-4 space-y-3 rounded-2xl border-2 border-sky-100 bg-white p-4">
            @if ($practice['csrf'])
                @csrf
            @endif
            <input type="hidden" name="question" value="{{ $key }}">
            <input type="hidden" name="tries" value="{{ $tries }}">

            @if ($isChoice)
                <fieldset class="space-y-2">
                    <legend class="mb-2 font-bold">{{ __('lesson.practice.question', ['n' => $number((string) ($qi + 1))]) }} @math($question['prompt'])</legend>
                    @foreach ($question['options'] as $oi => $option)
                        <label class="flex min-h-12 cursor-pointer items-center gap-3 rounded-xl border-2 border-slate-200 p-3 has-checked:border-sky-500 has-checked:bg-sky-50">
                            <input type="radio" name="answer" value="{{ $oi }}" class="h-6 w-6 shrink-0 accent-sky-600" @checked($mine !== null && $mine['answer'] === (string) $oi)>
                            <span>@math($option['text'])</span>
                        </label>
                    @endforeach
                </fieldset>
            @else
                <label for="a-{{ $key }}" class="block font-bold">{{ __('lesson.practice.question', ['n' => $number((string) ($qi + 1))]) }} @math($question['prompt'])</label>
                <input type="text" id="a-{{ $key }}" name="answer" value="{{ $mine['answer'] ?? '' }}"
                       inputmode="{{ str_contains($question['answer'], '.') ? 'decimal' : 'numeric' }}" maxlength="12" autocomplete="off" lang="en"
                       aria-label="{{ __('lesson.practice.your_answer') }}"
                       class="h-12 w-40 rounded-xl border-2 border-slate-300 px-3 text-2xl focus:border-emerald-500 focus:outline-none">
            @endif

            <button type="submit" class="min-h-12 rounded-full bg-emerald-600 px-6 font-bold text-white focus-visible:outline-4 focus-visible:outline-amber-400">{{ __('lesson.practice.check') }}</button>

            <div role="status" aria-live="polite">
                <div data-feedback="right" @if ($show !== 'right') hidden @endif class="rounded-xl border-2 border-emerald-300 bg-emerald-50 p-3 text-emerald-900">
                    <p class="font-bold">✔ {{ __('lesson.practice.right') }}</p>
                    @if ($isChoice)
                        <p>@math($question['options'][$correctIndex]['feedback'])</p>
                    @endif
                    <p>@math($question['explain'])</p>
                </div>
                @if ($isChoice)
                    @foreach ($question['options'] as $oi => $option)
                        @continue($option['correct'])
                        <div data-feedback="option-{{ $oi }}" @if ($show !== 'option-'.$oi) hidden @endif class="rounded-xl border-2 border-rose-200 bg-rose-50 p-3 text-rose-900">
                            <p class="font-bold">✗ {{ __('lesson.practice.wrong') }}</p>
                            <p>@math($option['feedback'])</p>
                            <p>{{ __('lesson.practice.try_again') }}</p>
                        </div>
                    @endforeach
                @else
                    @foreach ($question['mistakes'] ?? [] as $mi => $mistake)
                        <div data-feedback="mistake-{{ $mi }}" data-mistake="{{ $mistake['value'] }}" @if ($show !== 'mistake-'.$mi) hidden @endif class="rounded-xl border-2 border-rose-200 bg-rose-50 p-3 text-rose-900">
                            <p class="font-bold">✗ {{ __('lesson.practice.wrong') }}</p>
                            <p>@math($mistake['feedback'])</p>
                            <p>{{ __('lesson.practice.try_again') }}</p>
                        </div>
                    @endforeach
                    <div data-feedback="hint" @if ($show !== 'hint') hidden @endif class="rounded-xl border-2 border-amber-200 bg-amber-50 p-3 text-amber-950">
                        <p class="font-bold">✗ {{ __('lesson.practice.wrong') }}</p>
                        <p>@math($question['hint'])</p>
                        <p>{{ __('lesson.practice.try_again') }}</p>
                    </div>
                    <div data-feedback="invalid" @if ($show !== 'invalid') hidden @endif class="rounded-xl border-2 border-amber-200 bg-amber-50 p-3 text-amber-950">
                        <p>{{ __('lesson.practice.not_number') }}</p>
                    </div>
                @endif
            </div>

            <details data-solution @if ($mine === null || $show === 'right' || $tries < 2) hidden @endif class="rounded-xl bg-sky-50 p-3">
                <summary class="flex min-h-12 cursor-pointer items-center font-bold text-sky-900">{{ __('lesson.practice.solution') }}</summary>
                <p class="font-bold">@math(__('lesson.practice.answer_is', ['answer' => $isChoice ? $question['options'][$correctIndex]['text'] : $number($question['answer'])]))</p>
                <p>@math($question['explain'])</p>
            </details>
        </form>
    @endforeach
@endcomponent

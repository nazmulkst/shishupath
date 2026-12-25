<?php

namespace App\Enums;

use App\Support\Diagram;
use App\Support\PracticeAnswer;
use Closure;
use Illuminate\Validation\Rule;

/**
 * Lesson block types, one for each step of the teaching method. Quiz is
 * the only block of a chapter quiz and is never part of a lesson.
 */
enum BlockType: string
{
    case Objectives = 'objectives';
    case Story = 'story';
    case Explanation = 'explanation';
    case Visual = 'visual';
    case Steps = 'steps';
    case Methods = 'methods';
    case Mistake = 'mistake';
    case Summary = 'summary';
    case Audio = 'audio';
    case Practice = 'practice';
    case Quiz = 'quiz';

    /**
     * Cartoon characters that can present a block. Drawn as inline SVG in Phase 5.
     */
    public const CHARACTERS = ['guide'];

    public const MAX_AUDIO_LINES = 8;

    public const MAX_PRACTICE_QUESTIONS = 6;

    public const MIN_QUIZ_QUESTIONS = 3;

    public const MAX_QUIZ_QUESTIONS = 10;

    /**
     * Turns editor form state into stored content. The upload field may
     * hand over a clip id as a string or as a one-item list.
     *
     * @param  array<mixed>  $content
     * @return array<mixed>
     */
    public function prepare(array $content): array
    {
        if ($this === self::Practice || $this === self::Quiz) {
            return self::prepareQuestions($content);
        }

        if ($this === self::Visual && is_array($content['diagram'] ?? null)) {
            return ['diagram' => Diagram::prepare($content['diagram'])] + $content;
        }

        if ($this === self::Steps) {
            return self::prepareColumn($content);
        }

        if ($this === self::Methods && is_array($content['methods'] ?? null)) {
            $content['methods'] = array_map(
                fn (mixed $method): mixed => is_array($method) ? self::prepareColumn($method) : $method,
                $content['methods'],
            );

            return $content;
        }

        if ($this !== self::Audio || ! is_array($content['lines'] ?? null)) {
            return $content;
        }

        $content['lines'] = array_map(function (mixed $line): mixed {
            if (! is_array($line) || ! array_key_exists('audio', $line)) {
                return $line;
            }

            $audio = is_array($line['audio']) ? (array_values($line['audio'])[0] ?? null) : $line['audio'];

            if (is_string($audio) && ctype_digit($audio)) {
                $audio = (int) $audio;
            }

            if ($audio === null) {
                unset($line['audio']);
            } else {
                $line['audio'] = $audio;
            }

            return $line;
        }, $content['lines']);

        return $content;
    }

    /**
     * The column sum is optional: without an operator there is none.
     *
     * @param  array<mixed>  $content
     * @return array<mixed>
     */
    private static function prepareColumn(array $content): array
    {
        if (! is_array($content['column'] ?? null) || ! isset($content['column']['op'])) {
            unset($content['column']);

            return $content;
        }

        return ['column' => Diagram::prepareColumn($content['column'])] + $content;
    }

    /**
     * Numbers in either script become canonical English digits, so the
     * server and the browser compare like with like. Fields of the other
     * question kind are dropped.
     *
     * @param  array<mixed>  $content
     * @return array<mixed>
     */
    private static function prepareQuestions(array $content): array
    {
        if (! is_array($content['questions'] ?? null)) {
            return $content;
        }

        $number = fn (mixed $value): mixed => is_scalar($value) ? (PracticeAnswer::normalise((string) $value) ?? $value) : $value;

        $content['questions'] = array_map(function (mixed $question) use ($number): mixed {
            if (! is_array($question)) {
                return $question;
            }

            if (($question['kind'] ?? null) === 'choice') {
                unset($question['answer'], $question['mistakes'], $question['hint']);
                $question['options'] = array_map(
                    fn (mixed $option): mixed => is_array($option) ? ['correct' => (bool) ($option['correct'] ?? false)] + $option : $option,
                    is_array($question['options'] ?? null) ? $question['options'] : [],
                );
            }

            if (($question['kind'] ?? null) === 'number') {
                unset($question['options']);

                if (array_key_exists('answer', $question)) {
                    $question['answer'] = $number($question['answer']);
                }

                if (is_array($question['mistakes'] ?? null)) {
                    $question['mistakes'] = array_map(
                        fn (mixed $mistake): mixed => is_array($mistake) && array_key_exists('value', $mistake)
                            ? ['value' => $number($mistake['value'])] + $mistake
                            : $mistake,
                        $question['mistakes'],
                    );
                }
            }

            return $question;
        }, $content['questions']);

        return $content;
    }

    /**
     * The block types staff may use in a lesson or in a quiz.
     *
     * @return list<self>
     */
    public static function allowedIn(LessonKind $kind): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $type): bool => ($type === self::Quiz) === ($kind === LessonKind::Quiz),
        ));
    }

    /**
     * The clip ids an audio block's lines use.
     *
     * @param  array<mixed>  $content
     * @return list<int>
     */
    public static function audioIds(array $content): array
    {
        return collect(is_array($content['lines'] ?? null) ? $content['lines'] : [])
            ->map(fn (mixed $line): mixed => is_array($line) ? ($line['audio'] ?? null) : null)
            ->filter(fn (mixed $id): bool => is_int($id))
            ->values()
            ->all();
    }

    /**
     * Validation rules for a block's content of this type.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $step = [
            'text' => ['required', 'string'],
            'math' => ['nullable', 'string'],
        ];

        // Optional cartoon character who "says" this block on the lesson page.
        $character = ['character' => ['nullable', 'string', 'in:'.implode(',', self::CHARACTERS)]];

        return match ($this) {
            self::Objectives, self::Summary => [
                'items' => ['required', 'array', 'min:1'],
                'items.*' => ['required', 'string'],
            ],
            self::Story, self::Explanation => [
                'text' => ['required', 'string'],
                ...$character,
            ],
            self::Visual => [
                'caption' => ['required', 'string'],
                ...Diagram::rules(),
            ],
            self::Steps => [
                'problem' => ['required', 'string'],
                'steps' => ['required', 'array', 'min:1'],
                'steps.*.text' => $step['text'],
                'steps.*.math' => $step['math'],
                'column' => Diagram::columnRule(),
                'answer' => ['required', 'string'],
                ...$character,
            ],
            self::Methods => [
                'problem' => ['required', 'string'],
                'methods' => ['required', 'array', 'min:2'],
                'methods.*.name' => ['required', 'string'],
                'methods.*.steps' => ['required', 'array', 'min:1'],
                'methods.*.steps.*.text' => $step['text'],
                'methods.*.steps.*.math' => $step['math'],
                'methods.*.column' => Diagram::columnRule(),
                'answer' => ['required', 'string'],
            ],
            self::Mistake => [
                'wrong' => ['required', 'string'],
                'why' => ['required', 'string'],
                'fix' => ['required', 'string'],
                ...$character,
            ],
            // English words or sentences, each with its own short clip.
            self::Audio => [
                'lines' => ['required', 'array', 'min:1', 'max:'.self::MAX_AUDIO_LINES],
                'lines.*.en' => ['required', 'string', 'max:200'],
                'lines.*.bn' => ['nullable', 'string', 'max:200'],
                'lines.*.audio' => ['nullable', 'integer', Rule::exists('media', 'id')->where('mime_type', 'audio/mpeg')],
            ],
            self::Practice => self::questionRules(1, self::MAX_PRACTICE_QUESTIONS),
            self::Quiz => self::questionRules(self::MIN_QUIZ_QUESTIONS, self::MAX_QUIZ_QUESTIONS),
        };
    }

    /**
     * @return array<string, list<mixed>>
     */
    private static function questionRules(int $min, int $max): array
    {
        $number = 'regex:/^\d+(\.\d+)?$/';

        return [
            'questions' => ['required', 'array', 'min:'.$min, 'max:'.$max],
            'questions.*' => ['array', function (string $attribute, mixed $question, Closure $fail): void {
                if (! is_array($question)) {
                    return;
                }

                if (($question['kind'] ?? null) === 'choice' && is_array($question['options'] ?? null)) {
                    $correct = collect($question['options'])->filter(fn (mixed $o): bool => is_array($o) && ($o['correct'] ?? false) === true)->count();

                    if ($correct !== 1) {
                        $fail(__('admin.practice.one_correct'));
                    }
                }

                if (($question['kind'] ?? null) === 'number' && is_array($question['mistakes'] ?? null)) {
                    foreach ($question['mistakes'] as $mistake) {
                        if (is_array($mistake) && ($mistake['value'] ?? null) === ($question['answer'] ?? false)) {
                            $fail(__('admin.practice.mistake_is_answer'));
                        }
                    }
                }
            }],
            'questions.*.kind' => ['required', 'string', 'in:choice,number'],
            'questions.*.prompt' => ['required', 'string', 'max:500'],
            'questions.*.explain' => ['required', 'string', 'max:1000'],
            'questions.*.options' => ['exclude_unless:questions.*.kind,choice', 'required', 'array', 'min:2', 'max:4'],
            'questions.*.options.*.text' => ['required', 'string', 'max:200'],
            'questions.*.options.*.correct' => ['required', 'boolean'],
            'questions.*.options.*.feedback' => ['required', 'string', 'max:500'],
            'questions.*.answer' => ['exclude_unless:questions.*.kind,number', 'required', 'string', $number],
            'questions.*.mistakes' => ['exclude_unless:questions.*.kind,number', 'nullable', 'array', 'max:4'],
            'questions.*.mistakes.*.value' => ['required', 'string', $number],
            'questions.*.mistakes.*.feedback' => ['required', 'string', 'max:500'],
            'questions.*.hint' => ['exclude_unless:questions.*.kind,number', 'required', 'string', 'max:500'],
        ];
    }
}

<?php

namespace App\Enums;

use Illuminate\Validation\Rule;

/**
 * Lesson block types, one for each step of the teaching method.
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

    /**
     * Cartoon characters that can present a block. Drawn as inline SVG in Phase 5.
     */
    public const CHARACTERS = ['guide'];

    public const MAX_AUDIO_LINES = 8;

    /**
     * Turns editor form state into stored content. The upload field may
     * hand over a clip id as a string or as a one-item list.
     *
     * @param  array<mixed>  $content
     * @return array<mixed>
     */
    public function prepare(array $content): array
    {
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
     * @return array<string, list<string>>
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
                'diagram' => ['required', 'array'],
                'diagram.kind' => ['required', 'string', 'in:equal_groups'],
                'diagram.groups' => ['required', 'integer', 'min:1', 'max:12'],
                'diagram.per_group' => ['required', 'integer', 'min:1', 'max:12'],
                'diagram.item' => ['required', 'string'],
            ],
            self::Steps => [
                'problem' => ['required', 'string'],
                'steps' => ['required', 'array', 'min:1'],
                'steps.*.text' => $step['text'],
                'steps.*.math' => $step['math'],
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
        };
    }
}

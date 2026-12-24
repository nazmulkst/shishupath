<?php

namespace App\Enums;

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
            self::Audio => [
                'transcript' => ['required', 'string'],
            ],
        };
    }
}

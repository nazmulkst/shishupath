<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Enums\LessonKind;
use App\Models\Lesson;
use App\Models\LessonBlock;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Checks and compares a lesson's blocks. The editor (SaveLesson) and the
 * file import (ImportLesson) use the same rules.
 */
final class LessonBlocks
{
    /**
     * @param  array<int|string, mixed>  $blocks  Builder state: [{type, data}, ...]
     * @return list<array{type: string, content: array<mixed>}>
     */
    public static function validate(LessonKind $kind, array $blocks): array
    {
        $result = [];

        foreach (array_values($blocks) as $index => $block) {
            $block = is_array($block) ? $block : [];
            $type = is_string($block['type'] ?? null) ? BlockType::tryFrom($block['type']) : null;

            if ($type === null) {
                throw ValidationException::withMessages(["blocks.{$index}" => __('admin.lessons.invalid_block')]);
            }

            $content = $type->prepare(self::normalise(is_array($block['data'] ?? null) ? $block['data'] : []));
            $validator = Validator::make($content, $type->rules());

            if ($validator->fails()) {
                throw ValidationException::withMessages(
                    collect($validator->errors()->messages())
                        ->mapWithKeys(fn (array $messages, string $key): array => ["blocks.{$index}.{$key}" => $messages])
                        ->all(),
                );
            }

            $result[] = ['type' => $type->value, 'content' => $content];
        }

        self::checkFit($kind, $result);

        return $result;
    }

    /**
     * @param  list<array{type: string, content: array<mixed>}>  $blocks
     */
    public static function differ(Lesson $lesson, array $blocks): bool
    {
        $current = $lesson->blocks()->get()
            ->map(fn (LessonBlock $block): array => ['type' => $block->type->value, 'content' => self::normalise($block->content)])
            ->values()
            ->all();

        return self::canonical($current) !== self::canonical($blocks);
    }

    /**
     * @param  list<array{type: string, content: array<mixed>}>  $blocks
     */
    public static function replace(Lesson $lesson, array $blocks): void
    {
        // One by one, so the audit log records each removed block.
        $lesson->blocks()->get()->each(fn (LessonBlock $block) => $block->delete());

        foreach ($blocks as $index => $block) {
            $lesson->blocks()->create([
                'type' => $block['type'],
                'content' => $block['content'],
                'position' => $index + 1,
            ]);
        }
    }

    /**
     * A quiz is exactly one quiz block; a lesson has none.
     *
     * @param  list<array{type: string, content: array<mixed>}>  $blocks
     */
    private static function checkFit(LessonKind $kind, array $blocks): void
    {
        $types = array_column($blocks, 'type');

        if ($kind === LessonKind::Quiz && $types !== [BlockType::Quiz->value]) {
            throw ValidationException::withMessages(['blocks' => __('admin.quiz.one_block')]);
        }

        if ($kind === LessonKind::Lesson && in_array(BlockType::Quiz->value, $types, true)) {
            throw ValidationException::withMessages(['blocks' => __('admin.quiz.not_in_lesson')]);
        }
    }

    /**
     * Key order carries no meaning (PostgreSQL's jsonb reorders keys), so
     * sort keys before comparing. List order is kept.
     *
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private static function canonical(array $value): array
    {
        if (! array_is_list($value)) {
            ksort($value);
        }

        return array_map(fn (mixed $item): mixed => is_array($item) ? self::canonical($item) : $item, $value);
    }

    /**
     * Repeaters key their rows by random ids; store plain lists, and drop
     * empty optional fields.
     *
     * @param  array<mixed>  $value
     * @return array<mixed>
     */
    private static function normalise(array $value): array
    {
        $isList = $value !== [] && collect(array_keys($value))->every(
            fn (int|string $key): bool => is_int($key) || preg_match('/^[0-9a-f-]{36}$/i', $key) === 1,
        );

        $clean = [];

        foreach ($value as $key => $item) {
            if ($item === null || $item === '') {
                continue;
            }

            $clean[$key] = is_array($item) ? self::normalise($item) : $item;
        }

        return $isList ? array_values($clean) : $clean;
    }
}

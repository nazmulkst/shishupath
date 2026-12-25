<?php

namespace App\Actions\Lessons;

use App\Enums\BlockType;
use App\Enums\LessonKind;
use App\Enums\LessonStatus;
use App\Models\Lesson;
use App\Models\LessonBlock;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Creates or edits a lesson's working copy (fields and blocks).
 *
 * A real change records who made it and sends the lesson back to draft.
 * The published version, if any, stays live until the next publish.
 */
class SaveLesson
{
    /**
     * @param  array<string, mixed>  $attributes  chapter_id, slug, title, position, and kind for a new lesson
     * @param  array<int|string, mixed>  $blocks  Builder state: [{type, data}, ...]
     */
    public function handle(User $user, ?Lesson $lesson, array $attributes, array $blocks): Lesson
    {
        $lesson === null
            ? Gate::forUser($user)->authorize('create', Lesson::class)
            : Gate::forUser($user)->authorize('update', $lesson);

        $blocks = $this->validatedBlocks($blocks);
        $kind = $this->kind($lesson, $attributes['kind'] ?? null);
        $this->checkBlocksFit($kind, $blocks);

        if ($kind === LessonKind::Quiz) {
            $attributes = ['slug' => LessonKind::QUIZ_SLUG, 'position' => LessonKind::QUIZ_POSITION] + $attributes;
            $this->checkOnlyQuiz($lesson, $attributes);
        } elseif (($attributes['slug'] ?? null) === LessonKind::QUIZ_SLUG) {
            throw ValidationException::withMessages(['slug' => __('admin.quiz.reserved_slug')]);
        }

        return DB::transaction(function () use ($user, $lesson, $attributes, $blocks, $kind): Lesson {
            $lesson ??= new Lesson(['kind' => $kind, 'status' => LessonStatus::Draft, 'created_by' => $user->id]);
            $lesson->fill(collect($attributes)->only(['chapter_id', 'slug', 'title', 'position'])->all());

            $blocksChanged = ! $lesson->exists || self::canonical($this->currentBlocks($lesson)) !== self::canonical($blocks);

            if ($lesson->isDirty() || $blocksChanged) {
                $lesson->updated_by = $user->id;

                if ($lesson->status !== LessonStatus::Draft) {
                    $lesson->status = LessonStatus::Draft;
                }
            }

            $lesson->save();

            if ($blocksChanged) {
                $lesson->blocks()->delete();

                foreach ($blocks as $index => $block) {
                    $lesson->blocks()->create([
                        'type' => $block['type'],
                        'content' => $block['content'],
                        'position' => $index + 1,
                    ]);
                }
            }

            return $lesson->refresh();
        });
    }

    /**
     * The kind is chosen once, when the lesson or quiz is created.
     */
    private function kind(?Lesson $lesson, mixed $given): LessonKind
    {
        $kind = match (true) {
            $given instanceof LessonKind => $given,
            $given === null => $lesson->kind ?? LessonKind::Lesson,
            is_string($given) => LessonKind::tryFrom($given),
            default => null,
        };

        if ($kind === null || ($lesson !== null && $lesson->kind !== $kind)) {
            throw ValidationException::withMessages(['kind' => __('admin.quiz.kind_fixed')]);
        }

        return $kind;
    }

    /**
     * A quiz is exactly one quiz block; a lesson has none.
     *
     * @param  list<array{type: string, content: array<mixed>}>  $blocks
     */
    private function checkBlocksFit(LessonKind $kind, array $blocks): void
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
     * A clear message before the unique index would refuse it.
     *
     * @param  array<string, mixed>  $attributes
     */
    private function checkOnlyQuiz(?Lesson $lesson, array $attributes): void
    {
        $exists = Lesson::query()
            ->where('chapter_id', $attributes['chapter_id'] ?? $lesson?->chapter_id)
            ->where('slug', LessonKind::QUIZ_SLUG)
            ->when($lesson !== null, fn ($query) => $query->whereKeyNot($lesson?->id))
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages(['chapter_id' => __('admin.quiz.one_per_chapter')]);
        }
    }

    /**
     * @param  array<int|string, mixed>  $blocks
     * @return list<array{type: string, content: array<mixed>}>
     */
    private function validatedBlocks(array $blocks): array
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

        return $result;
    }

    /**
     * @return list<array{type: string, content: array<mixed>}>
     */
    private function currentBlocks(Lesson $lesson): array
    {
        return $lesson->blocks()->get()
            ->map(fn (LessonBlock $block): array => ['type' => $block->type->value, 'content' => self::normalise($block->content)])
            ->values()
            ->all();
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
    public static function normalise(array $value): array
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

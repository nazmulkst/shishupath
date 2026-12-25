<?php

namespace App\Support;

use App\Enums\LessonKind;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;
use JsonException;

/**
 * One lesson or quiz written as a file:
 * database/content/class-4/{subject}/{chapter}/{position}-{slug}.json or quiz.json.
 */
final readonly class LessonFile
{
    /**
     * @param  list<array{type: string, content: array<mixed>}>  $blocks
     */
    private function __construct(
        public string $chapter,
        public LessonKind $kind,
        public string $slug,
        public string $title,
        public int $position,
        public array $blocks,
    ) {}

    /**
     * Every file under a course folder, in chapter and lesson order.
     *
     * @return list<string>
     */
    public static function paths(string $folder): array
    {
        $paths = glob($folder.'/*/*.json') ?: [];
        sort($paths, SORT_NATURAL);

        return $paths;
    }

    /**
     * @throws InvalidArgumentException When the file cannot become a lesson.
     */
    public static function read(string $path): self
    {
        $name = basename(dirname($path)).'/'.basename($path);

        if (preg_match('/^(?:(\d{2})-([a-z0-9-]+)|quiz)\.json$/', basename($path), $match) !== 1) {
            throw new InvalidArgumentException("{$name}: the file name must be NN-slug.json or quiz.json");
        }

        try {
            $data = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        } catch (JsonException $e) {
            throw new InvalidArgumentException("{$name}: not valid JSON ({$e->getMessage()})");
        }

        $title = is_array($data) ? ($data['title'] ?? null) : null;
        $blocks = is_array($data) ? ($data['blocks'] ?? null) : null;

        if (! is_string($title) || trim($title) === '' || ! is_array($blocks) || $blocks === []) {
            throw new InvalidArgumentException("{$name}: needs a title and blocks");
        }

        $kind = isset($match[2]) ? LessonKind::Lesson : LessonKind::Quiz;

        if (($match[2] ?? null) === LessonKind::QUIZ_SLUG) {
            throw new InvalidArgumentException("{$name}: the slug \"quiz\" is only for quiz.json");
        }

        try {
            $blocks = LessonBlocks::validate($kind, array_map(self::toBuilderBlock(...), $blocks));
        } catch (ValidationException $e) {
            $errors = collect($e->errors())->map(fn (array $messages, string $key): string => $key.': '.$messages[0]);

            throw new InvalidArgumentException($name.': '.$errors->implode('; '));
        }

        return new self(
            basename(dirname($path)),
            $kind,
            $match[2] ?? LessonKind::QUIZ_SLUG,
            $title,
            isset($match[1]) ? (int) $match[1] : LessonKind::QUIZ_POSITION,
            $blocks,
        );
    }

    /**
     * A question's "check" sum, and the list of "false" sentences a block
     * or question shows on purpose, are for the content tests only.
     *
     * @return array<string, mixed>
     */
    private static function toBuilderBlock(mixed $block): array
    {
        $block = is_array($block) ? $block : [];
        $content = is_array($block['content'] ?? null) ? array_diff_key($block['content'], ['false' => true]) : [];

        if (is_array($content['questions'] ?? null)) {
            $content['questions'] = array_map(
                fn (mixed $question): mixed => is_array($question) ? array_diff_key($question, ['check' => true, 'false' => true]) : $question,
                $content['questions'],
            );
        }

        return ['type' => $block['type'] ?? null, 'data' => $content];
    }
}

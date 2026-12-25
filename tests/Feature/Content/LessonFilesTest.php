<?php

namespace Tests\Feature\Content;

use App\Enums\LessonKind;
use App\Support\LessonFile;
use App\Support\PracticeAnswer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Arithmetic;
use Tests\TestCase;

/**
 * Checks what a machine can check in the lesson files: the sums, the
 * structure and that no topic is missing. A person still reads each lesson.
 */
class LessonFilesTest extends TestCase
{
    private const FOLDER = __DIR__.'/../../../database/content/class-4/math';

    /**
     * The topics of the NCTB Class 4 Math book (docs/nctb-class4-books.md)
     * and the lesson for each.
     */
    private const TOPICS = [
        'number-and-place-value' => ['place-value', 'commas-and-systems', 'comparing-numbers', 'largest-and-smallest', 'number-patterns'],
        'addition-and-subtraction' => ['adding-with-carrying', 'subtracting-with-borrowing', 'add-and-subtract-related', 'word-problems'],
        // equal-groups and 24-times-3 come from the sample seeder, with the quiz.
        'multiplication' => ['by-10-100-1000', 'two-digit-multiplier', 'easy-ways-and-word-problems'],
        'division' => ['sharing-and-remainder', 'one-digit-divisor', 'two-digit-divisor', 'checking-division', 'multiply-and-divide'],
        'number-sentences' => ['math-symbols', 'right-or-wrong', 'unknown-number', 'order-of-operations', 'make-number-sentences'],
        'multiples-and-factors' => ['multiples', 'factors', 'prime-numbers', 'prime-factors', 'divisible-by-2-5-10'],
        'fractions' => ['proper-and-improper', 'mixed-numbers', 'equivalent-fractions', 'lowest-terms', 'comparing-fractions', 'add-and-subtract-fractions'],
        'decimals' => ['tenths', 'decimals-in-measuring', 'comparing-decimals', 'add-and-subtract-decimals'],
        'measurement' => ['length', 'perimeter', 'weight', 'liquid-volume', 'counting-area', 'area-of-rectangles', 'units-of-time', 'adding-time', 'dates-and-calendar'],
        'geometry' => ['measuring-angles', 'kinds-of-angles', 'perpendicular-lines', 'parallel-lines', 'triangles-by-sides', 'triangles-by-angles', 'drawing-triangles', 'rectangle-and-square', 'geometric-patterns'],
        'data' => ['tally-table', 'reading-bar-graphs', 'drawing-bar-graphs'],
    ];

    /**
     * @return array<string, array{string}>
     */
    public static function files(): array
    {
        $files = [];

        foreach (LessonFile::paths(self::FOLDER) as $path) {
            $files[basename(dirname($path)).'/'.basename($path)] = [$path];
        }

        return $files;
    }

    public function test_every_topic_of_the_finished_chapters_has_a_lesson(): void
    {
        $found = [];

        foreach (self::files() as [$path]) {
            $file = LessonFile::read($path);
            $found[$file->chapter][] = $file->slug;
        }

        $expected = array_map(fn (array $slugs): array => [...$slugs, LessonKind::QUIZ_SLUG], self::TOPICS);
        array_pop($expected['multiplication']);

        $this->assertEqualsCanonicalizing(array_keys($expected), array_keys($found));

        foreach ($expected as $chapter => $slugs) {
            $this->assertSame($slugs, $found[$chapter], $chapter);
        }
    }

    #[DataProvider('files')]
    public function test_a_file_has_every_step_of_the_teaching_method(string $path): void
    {
        $file = LessonFile::read($path);
        $types = array_column($file->blocks, 'type');

        if ($file->kind === LessonKind::Quiz) {
            $this->assertCount(5, $file->blocks[0]['content']['questions']);

            return;
        }

        foreach (['objectives', 'story', 'visual', 'explanation', 'mistake', 'practice', 'summary'] as $type) {
            $this->assertContains($type, $types);
        }

        $this->assertNotEmpty(array_intersect(['steps', 'methods'], $types), 'Needs a worked example.');

        $questions = $file->blocks[array_search('practice', $types, true)]['content']['questions'];
        $this->assertGreaterThanOrEqual(3, count($questions));
        $this->assertCount(2, array_unique(array_column($questions, 'kind')), 'Use both kinds of question.');
    }

    #[DataProvider('files')]
    public function test_every_sum_in_the_text_is_true(string $path): void
    {
        $checked = 0;

        foreach ($this->trueTexts($this->raw($path)) as $text) {
            foreach (Arithmetic::statements($text) as $statement => $isTrue) {
                $this->assertTrue($isTrue, "{$statement} in: {$text}");
                $checked++;
            }

            $this->assertDoesNotMatchRegularExpression('/[\d০-৯]\s*[-–x*]\s*[\d০-৯]/u', $text, 'Use − and ×, so the sum can be checked.');
        }

        $this->assertGreaterThan(0, $checked);
    }

    #[DataProvider('files')]
    public function test_every_number_answer_matches_its_check_sum(string $path): void
    {
        foreach ($this->questions($path) as $question) {
            if ($question['kind'] !== 'number') {
                continue;
            }

            $this->assertArrayHasKey('check', $question, $question['prompt']);
            $this->assertEqualsWithDelta(Arithmetic::evaluate($question['check']), (float) $question['answer'], 1e-9, $question['prompt']);
            $this->assertTrue(PracticeAnswer::check($question, $question['answer'])['correct'] ?? false);
            $this->assertNotEmpty($question['mistakes'], 'Explain at least one common wrong answer: '.$question['prompt']);
        }

        $this->addToAssertionCount(1);
    }

    public function test_no_question_is_asked_twice(): void
    {
        $prompts = [];

        foreach (self::files() as [$path]) {
            $prompts = [...$prompts, ...array_column($this->questions($path), 'prompt')];
        }

        // Only the short general question may appear again.
        $prompts = array_values(array_diff($prompts, ['কোনটি ঠিক?']));
        $this->assertSame([], array_values(array_diff_assoc($prompts, array_unique($prompts))));
    }

    public function test_the_checker_finds_wrong_sums(): void
    {
        $this->assertSame(['23 * 4 = 82' => false], Arithmetic::statements('২৩ × ৪ = ৮২।'));
        $this->assertSame(['1200 + 150 = 1350' => true], Arithmetic::statements('তাই ১,২০০ + ১৫০ = ১,৩৫০ টাকা'));
        $this->assertSame(['7 * 5 = 35' => true], Arithmetic::statements('৭ × ৫ = ৩৫-এর ৩ দশক'));
        $this->assertSame(['2 + 3 * 4 = 14' => true, '14 = 20' => false], Arithmetic::statements('২ + ৩ × ৪ = ১৪ = ২০'));
        $this->assertSame([], Arithmetic::statements('৩,৪৫৬ < ৩,৪☐৬'));
        $this->assertSame(['12 ≯ 12' => true, '9 ≮ 12' => false], Arithmetic::statements('১২ ≯ ১২ আর ৯ ≮ ১২'));
        $this->assertSame(['8 + 4 ≠ 12' => false], Arithmetic::statements('৮ + ৪ ≠ ১২'));
        $this->assertSame(['(90 - (25 + 15)) / 5 = 10' => true], Arithmetic::statements('{৯০ − (২৫ + ১৫)} ÷ ৫ = ১০'));
        $this->assertSame(['(3/8) + (2/8) = (5/8)' => true], Arithmetic::statements('৩/৮ + ২/৮ = ৫/৮'));
        $this->assertSame(['(1+3/4) = (7/4)' => true], Arithmetic::statements('১ ৩/৪ = ৭/৪'));
        $this->assertSame(['(2/9) + (5/9) = (7/18)' => false], Arithmetic::statements('২/৯ + ৫/৯ = ৭/১৮'));
        $this->assertSame([], Arithmetic::statements('২৩/৭ = ৩ ☐/৭, আর ৫/৭ = ২৫/☐'));
        $this->assertSame(['60 + 30 = 90' => true], Arithmetic::statements('৬০° + ৩০° = ৯০°'));
        $this->assertSame([true], array_values(Arithmetic::statements('৪ কিমি ৮০ মি = ৪০৮০ মি')));
        $this->assertSame([false], array_values(Arithmetic::statements('৪ কিমি ৮০ মি = ৪৮০ মি')));
        $this->assertSame([true], array_values(Arithmetic::statements('২ × ৬০ মিনিট = ২ ঘণ্টা')));
        $this->assertSame([false], array_values(Arithmetic::statements('১ বর্গ মি = ১০০ বর্গ সেমি')));
        $this->assertSame([], Arithmetic::statements('৪ কিমি = ☐ মি'));
        $this->assertSame([], Arithmetic::statements('২৪ সেমি = ২৩ সেমি ☐ মিমি'));
        $this->assertSame([], Arithmetic::statements('☐ + ২৫ = ৭০, আর ক = ৫'));
    }

    /**
     * All text that must be true: not the wrong example of a "mistake"
     * block, not the wrong options of a question, and not the sentences
     * listed under "false", which must really be false.
     *
     * @param  array<mixed>  $value
     * @return list<string>
     */
    private function trueTexts(array $value): array
    {
        if (($value['correct'] ?? null) === false) {
            unset($value['text']);
        }

        $false = $value['false'] ?? [];
        unset($value['false']);

        foreach ($false as $sentence) {
            $this->assertSame([false], array_values(Arithmetic::statements($sentence)), $sentence);
        }

        unset($value['wrong'], $value['check'], $value['kind'], $value['type'], $value['op']);
        $texts = [];

        foreach ($value as $item) {
            if (is_array($item)) {
                $texts = [...$texts, ...$this->trueTexts($item)];
            } elseif (is_string($item)) {
                $texts[] = str_replace($false, '', $item);
            }
        }

        return $texts;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function questions(string $path): array
    {
        return collect($this->raw($path)['blocks'])->flatMap(fn (array $block): array => $block['content']['questions'] ?? [])->values()->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function raw(string $path): array
    {
        return json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
    }
}

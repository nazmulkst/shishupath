<?php

namespace Tests\Feature\Content;

use App\Enums\LessonKind;
use App\Support\AudioCheck;
use App\Support\LessonClips;
use App\Support\LessonFile;
use App\Support\MathText;
use App\Support\PracticeAnswer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Checks what a machine can check in the English Grammar lesson files: the
 * structure, that no topic is missing, and that nothing from the printed
 * grammar book schools use is reused. A person still reads each lesson.
 */
class GrammarLessonFilesTest extends TestCase
{
    private const FOLDER = __DIR__.'/../../../database/content/class-4/english-grammar';

    private const ENGLISH = __DIR__.'/../../../database/content/class-4/english';

    /**
     * The topics of every unit (docs/grammar-class4.md), and the lesson for
     * each.
     */
    private const TOPICS = [
        'kinds-of-nouns' => ['common-and-proper', 'collective-nouns', 'compound-nouns', 'concrete-and-abstract'],
        'nouns-and-number' => ['making-plurals', 'countable-and-uncountable', 'some-much-and-many'],
        'verb-forms' => ['four-forms-of-a-verb', 'simple-tenses', 'continuous-tenses'],
        'the-ing-form' => ['ing-with-helping-verbs', 'ing-as-a-describing-word'],
        'perfect-tenses' => ['past-participles', 'present-perfect', 'past-and-future-perfect'],
        'conjunctions' => ['and-but-or-so', 'because-when-and-if'],
        'pronouns' => ['what-a-pronoun-does', 'using-pronouns-clearly'],
        'personal-pronouns' => ['first-second-third-person', 'subject-and-object-pronouns', 'my-and-mine'],
        'kinds-of-adjectives' => ['what-kind', 'how-many-and-how-much', 'this-that-these-those'],
        'comparing-with-adjectives' => ['er-and-est', 'more-and-most', 'good-better-best'],
        'adverbs' => ['how-adverbs', 'where-and-when-adverbs'],
        'comparing-with-adverbs' => ['faster-and-more-carefully', 'good-or-well'],
        'interjections' => ['words-for-feelings', 'using-interjections'],
        'prepositions' => ['prepositions-of-place', 'time-and-movement', 'the-object-of-a-preposition'],
        'subject-and-verb' => ['subject-and-predicate', 'making-the-verb-agree', 'tricky-subjects'],
        'kinds-of-sentences' => ['telling-and-asking', 'orders-and-feelings', 'saying-no'],
        'verbs-and-objects' => ['verbs-with-objects', 'verbs-without-objects', 'two-objects'],
        'punctuation' => ['end-marks', 'using-commas', 'capital-letters'],
        'writing-a-letter' => ['a-letter-step-by-step', 'letters-for-every-reason'],
        'writing-an-essay' => ['three-parts-of-an-essay', 'from-points-to-paragraphs'],
        'writing-a-story' => ['from-outline-to-story', 'making-a-story-lively'],
        'writing-a-diary' => ['what-a-diary-is', 'writing-an-entry'],
    ];

    /**
     * The printed grammar book's title, and the names and stories in it.
     * Ours are our own.
     */
    private const BOOK_NAMES = [
        'Grammar Tree', 'Jayant', 'Geetha', 'Govind', 'Rabeya', 'Jasmine', 'Susan', 'Latif', 'Sinha', 'Giri', 'Fatima',
        'Dummling', 'Canty', 'Cantry', 'All-Blue', 'Mowgli', 'Wonka', 'Water-Babies', 'Father William',
        'Padma is a river',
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

    public function test_every_topic_of_the_finished_units_has_a_lesson_and_a_quiz(): void
    {
        $found = [];

        foreach (self::files() as [$path]) {
            $file = LessonFile::read($path);
            $found[$file->chapter][] = $file->slug;
        }

        $expected = array_map(fn (array $slugs): array => [...$slugs, LessonKind::QUIZ_SLUG], self::TOPICS);

        $this->assertEqualsCanonicalizing(array_keys($expected), array_keys($found));

        foreach ($expected as $unit => $slugs) {
            $this->assertSame($slugs, $found[$unit], $unit);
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

        foreach (['objectives', 'story', 'explanation', 'steps', 'mistake', 'practice', 'summary'] as $type) {
            $this->assertContains($type, $types);
        }

        $questions = $file->blocks[array_search('practice', $types, true)]['content']['questions'];
        $this->assertGreaterThanOrEqual(3, count($questions));
    }

    #[DataProvider('files')]
    public function test_a_lesson_has_lines_to_listen_to_each_with_a_clip_that_suits_a_slow_phone(string $path): void
    {
        $file = LessonFile::read($path);
        $audio = array_values(array_filter($file->blocks, fn (array $block): bool => $block['type'] === 'audio'));

        if ($file->kind === LessonKind::Quiz) {
            $this->assertSame([], $audio);

            return;
        }

        $this->assertCount(1, $audio, 'One "listen and say" block per lesson.');
        $lines = $audio[0]['content']['lines'];
        $this->assertGreaterThanOrEqual(4, count($lines));
        $en = array_column($lines, 'en');
        $this->assertSame($en, array_unique($en), 'A line is there twice.');

        foreach ($lines as $line) {
            $this->assertSame('en', MathText::lang($line['en']), 'Only English is spoken: '.$line['en']);
            $this->assertDoesNotMatchRegularExpression('/_|\(|:/', $line['en'], 'Say a whole sentence or word, with no blank, bracket or speaker: '.$line['en']);
            $this->assertMatchesRegularExpression('/\p{Bengali}/u', $line['bn'] ?? '', 'Give the Bangla meaning: '.$line['en']);
        }

        foreach ($lines as $line) {
            $clip = LessonClips::path(dirname($path), $line['en']);
            $this->assertFileExists($clip, 'No clip yet for "'.$line['en'].'": run php artisan shishupath:make-audio');
            $this->assertNull(AudioCheck::problem((string) file_get_contents($clip)), $line['en']);
        }
    }

    #[DataProvider('files')]
    public function test_every_question_can_be_answered_and_explains_wrong_answers(string $path): void
    {
        foreach ($this->questions($path) as $question) {
            if ($question['kind'] === 'choice') {
                $texts = array_column($question['options'], 'text');
                $this->assertSame($texts, array_unique($texts), 'Two options say the same: '.$question['prompt']);

                continue;
            }

            $this->assertTrue(PracticeAnswer::check($question, $question['answer'])['correct'] ?? false, $question['prompt']);
            $this->assertNotEmpty($question['mistakes'], 'Explain at least one common wrong answer: '.$question['prompt']);
        }

        $this->addToAssertionCount(1);
    }

    #[DataProvider('files')]
    public function test_nothing_from_the_printed_grammar_book_is_used(string $path): void
    {
        $text = (string) file_get_contents($path);

        foreach (self::BOOK_NAMES as $name) {
            $this->assertDoesNotMatchRegularExpression('/\b'.$name.'\b/', $text, $name);
        }
    }

    public function test_no_question_is_asked_twice_here_or_in_the_english_lessons(): void
    {
        $prompts = [];

        foreach ([...LessonFile::paths(self::FOLDER), ...LessonFile::paths(self::ENGLISH)] as $path) {
            $prompts = [...$prompts, ...array_column($this->questions($path), 'prompt')];
        }

        $this->assertSame([], array_values(array_diff_assoc($prompts, array_unique($prompts))));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function questions(string $path): array
    {
        $raw = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        return collect($raw['blocks'])->flatMap(fn (array $block): array => $block['content']['questions'] ?? [])->values()->all();
    }
}

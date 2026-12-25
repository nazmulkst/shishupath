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
 * Checks what a machine can check in the English lesson files: the
 * structure, that no topic is missing, and that no name from the class
 * book is reused. A person still reads each lesson.
 */
class EnglishLessonFilesTest extends TestCase
{
    private const FOLDER = __DIR__.'/../../../database/content/class-4/english';

    /**
     * The topics of the units written so far of English for Today, Class
     * Four (docs/nctb-class4-books.md), and the lesson for each.
     */
    private const TOPICS = [
        'introducing-one-another' => ['greetings', 'about-me', 'about-my-friend'],
        'have-a-great-day' => ['how-are-you', 'good-wishes'],
        'my-school-assembly' => ['our-assembly', 'what-are-they-doing', 'at-and-in'],
        'enjoying-annual-sports' => ['sports-day-plans', 'short-forms', 'good-luck'],
        'the-little-doctor' => ['a-little-doctor', 'a-an-the', 'step-by-step', 'can-and-could'],
        'sounds-and-numbers' => ['two-beat-words', 'numbers-to-1000', 'number-words', 'ordinal-numbers'],
        'telling-the-time' => ['what-time-is-it', 'am-and-pm', 'my-day'],
        'my-family' => ['our-family', 'nouns', 'pronouns'],
        'gardening' => ['our-garden', 'one-and-many', 'opposite-words', 'simple-past'],
        'a-letter-to-a-friend' => ['parts-of-a-letter', 'writing-a-letter', 'addressing-an-envelope'],
        'a-holiday-trip' => ['our-trip', 'present-perfect', 'planning-a-trip'],
        'making-friends' => ['a-new-friend', 'making-plans', 'a-good-friend'],
        'visiting-the-book-fair' => ['book-fair-plans', 'telling-the-sequence', 'filling-in-a-form'],
        'tears-of-the-earth' => ['our-earth-poem', 'rhyming-words', 'a-promise-to-the-earth'],
        'environment-pollution' => ['a-dirty-pond', 'kinds-of-pollution', 'happening-now'],
        'talking-with-a-nepalese-boy' => ['a-visitor-from-nepal', 'adjectives', 'making-questions'],
        'the-land-of-mountains' => ['nepal', 'punctuation', 'places-in-bangladesh'],
        'caring-for-others' => ['helping-people-in-need', 'a-kind-heart', 'past-continuous'],
    ];

    /**
     * Names and places in the class book's stories. Ours are our own.
     */
    private const BOOK_NAMES = [
        'Fariha', 'Shuvo', 'Razib', 'Ripa', 'Rahat', 'Aliya', 'Nasima', 'Riad', 'Rahim', 'Salma',
        'Safipur', 'Chandpur', 'Azimia', 'Hemayetpur', 'Fulbaria', 'Kaladeba', 'Kapasia',
        // Units 7 to 13.
        'Mitu', 'Jerin', 'Rita', 'Rakib', 'Nasrin', 'Amir', 'Razia', 'Sumi', 'Nikhil', 'Mahmud', 'Rina',
        'Taslima', 'Monir', 'Mamun', 'Hasib', 'Malek', 'Tarek', 'Rubel', 'Rajib', 'Biplob', 'Anika',
        'Parvin', 'Nipa', 'Joseph', 'Taposi',
        'Kazipara', 'Savar', 'Buriganga', 'Aftabnagar', 'Badda', 'Garjantali', 'Ramgarh', 'Khagrachari', 'Lalbagh',
        // Units 13 to 18.
        'Kaniz', 'Sajal', 'Konica', 'Sharmin', 'Nusair', 'Samin', 'Zarin', 'Biraj', 'Thapa', 'Udoy', 'Masud',
        'Shanta', 'Lily', 'Abid', 'Neelima', 'Abdul',
        'Mirpur', 'Rampura', 'Armanitola', 'Pokhara', 'Phewa', 'Chitwan', 'Annapurna', 'Manaslu', 'Dhaulagiri',
        'Dashain', 'Ahsan', 'Gambuj', 'Bandarban', 'Sundarbans', 'khichuri',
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
    public function test_no_name_or_place_from_the_class_book_is_used(string $path): void
    {
        $text = (string) file_get_contents($path);

        foreach (self::BOOK_NAMES as $name) {
            $this->assertDoesNotMatchRegularExpression('/\b'.$name.'\b/', $text, $name);
        }
    }

    public function test_no_question_is_asked_twice(): void
    {
        $prompts = [];

        foreach (self::files() as [$path]) {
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

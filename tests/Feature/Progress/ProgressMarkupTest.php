<?php

namespace Tests\Feature\Progress;

use App\Support\VersionQuestions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * What resources/js/progress.js reads from the public pages. The pages
 * themselves still store nothing and set no cookies.
 */
class ProgressMarkupTest extends TestCase
{
    use ProgressConcerns;
    use RefreshDatabase;

    private const QUIZ = '/class-4/math/multiplication/quiz';

    private const ID = '0b7e9c1a-3f2d-4c5b-9a8e-1d2c3b4a5f60';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedChapter();
        $this->withoutVite();
    }

    public function test_a_lesson_names_its_version_and_practice_questions(): void
    {
        $lesson = $this->lesson();
        $version = $this->liveVersion($lesson);

        $this->get('/class-4/math/multiplication/equal-groups')->assertOk()
            ->assertSee('data-lesson="'.$lesson->id.'" data-version="'.$version->version.'"', false)
            ->assertSee('data-questions="'.e((string) json_encode(VersionQuestions::practiceKeys($version))).'"', false);
    }

    public function test_the_chapter_has_places_for_ticks_and_stars(): void
    {
        $this->get('/class-4/math/multiplication')->assertOk()
            ->assertSee('data-done-for="'.$this->lesson()->id.'"', false)
            ->assertSee('data-stars-for="'.$this->quiz()->id.'" data-stars="3"', false);
    }

    public function test_a_finished_quiz_gives_the_phone_its_attempt(): void
    {
        $quiz = $this->quiz();
        $response = $this->post(self::QUIZ, ['answers' => self::ALL_RIGHT, 'attempt' => self::ID])->assertOk();

        preg_match('/data-progress-attempt="([^"]+)"/', (string) $response->getContent(), $match);
        $this->assertSame(
            ['attempt' => self::ID, 'lesson' => $quiz->id, 'version' => $this->liveVersion($quiz)->version, 'answers' => self::ALL_RIGHT, 'stars' => 3],
            json_decode(html_entity_decode($match[1], ENT_QUOTES), true),
        );
        $this->assertSame([], $response->headers->getCookies());
    }

    public function test_gaps_keep_the_attempt_id_and_a_strange_id_is_dropped(): void
    {
        $this->post(self::QUIZ, ['answers' => ['24'], 'attempt' => self::ID])->assertOk()
            ->assertSee('name="attempt" value="'.self::ID.'"', false);

        foreach (['not-an-id', ['x'], '"><script>'] as $id) {
            $this->post(self::QUIZ, ['answers' => self::ALL_RIGHT, 'attempt' => $id])->assertOk()
                ->assertDontSee('data-progress-attempt', false);
        }

        $this->get(self::QUIZ)->assertSee('name="attempt" value=""', false);
    }
}

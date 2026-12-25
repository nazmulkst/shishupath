<?php

namespace Tests\Feature\Public;

use App\Models\Lesson;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

/**
 * Phase 15 security review: the public side.
 */
class HardeningTest extends TestCase
{
    use RefreshDatabase;

    private const QUIZ = '/class-4/math/multiplication/quiz';

    private const ALL_RIGHT = ['24', '2', '6', '85', '1'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Vite::useHotFile(storage_path('framework/testing/no-vite-hot-file'));
        $this->withoutVite();
    }

    public function test_a_just_replaced_quiz_is_scored_as_seen_and_older_ones_never_return(): void
    {
        $quiz = Lesson::where('slug', 'quiz')->sole();
        $old = $quiz->publishedVersion;
        $blocks = $old->blocks;
        $blocks[0]['content']['questions'][0]['answer'] = '99';
        $new = $quiz->versions()->create(['version' => 2, 'title' => $old->title, 'blocks' => $blocks, 'published_at' => now()]);
        $quiz->update(['published_version_id' => $new->id]);

        // A page cached a minute ago still asks the old questions.
        $this->post(self::QUIZ, ['answers' => self::ALL_RIGHT, 'version' => '1'])->assertOk()->assertSee('৫টির মধ্যে ৫টি ঠিক');

        // Long after it was replaced, version 1 is not shown again.
        $this->travel(31)->minutes();
        $this->post(self::QUIZ, ['answers' => self::ALL_RIGHT, 'version' => '1'])->assertOk()->assertSee('৫টির মধ্যে ৪টি ঠিক');
        $this->post(self::QUIZ, ['answers' => self::ALL_RIGHT, 'version' => '7'])->assertOk()->assertSee('৫টির মধ্যে ৪টি ঠিক');
    }

    public function test_answers_sent_without_the_script_are_limited_but_pages_are_not(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->post(self::QUIZ, ['answers' => self::ALL_RIGHT])->assertOk();
        }

        $this->post(self::QUIZ, ['answers' => self::ALL_RIGHT])->assertStatus(429);
        $this->get(self::QUIZ)->assertOk();
        $this->withServerVariables(['REMOTE_ADDR' => '10.4.4.4'])->post(self::QUIZ, ['answers' => self::ALL_RIGHT])->assertOk();
    }

    public function test_a_forged_host_is_refused_on_a_server(): void
    {
        config(['app.url' => 'https://site.test']);
        $this->app['env'] = 'production';

        try {
            $this->get('https://evil.test/class-4/math')->assertStatus(400);
            $this->get('https://site.test/class-4/math')->assertOk();
        } finally {
            $this->app['env'] = 'testing';
            // A static setting: later tests must not inherit it.
            Request::setTrustedHosts([]);
        }
    }

    public function test_the_session_cookie_cannot_be_set_by_a_sibling_subdomain(): void
    {
        $config = function (array $env): string {
            foreach ($env as $key => $value) {
                putenv("{$key}={$value}");
                $_ENV[$key] = $value;
                $_SERVER[$key] = $value;
            }
            $cookie = (require config_path('session.php'))['cookie'];
            foreach (array_keys($env) as $key) {
                putenv($key);
                unset($_ENV[$key], $_SERVER[$key]);
            }

            return $cookie;
        };

        $this->assertStringStartsWith('__Host-', $config(['SESSION_SECURE_COOKIE' => 'true', 'SESSION_DOMAIN' => '']));
        $this->assertStringStartsNotWith('__Host-', $config(['SESSION_SECURE_COOKIE' => 'false']));
        $this->assertStringStartsNotWith('__Host-', $config(['SESSION_SECURE_COOKIE' => 'true', 'SESSION_DOMAIN' => '.example.test']));
    }
}

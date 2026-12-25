<?php

namespace Tests\Feature\Public;

use App\Actions\Lessons\ImportLesson;
use App\Actions\Lessons\PublishLesson;
use App\Actions\Lessons\UnpublishLesson;
use App\Enums\LessonKind;
use App\Http\Middleware\StrictContentSecurityPolicy;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\User;
use App\Support\OfflineAssets;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\Response;
use Tests\TestCase;

/**
 * Phase 14: installing on a phone, and chapters kept for use without internet.
 */
class OfflineTest extends TestCase
{
    use RefreshDatabase;

    private const CHAPTER = '/class-4/math/multiplication';

    private const LIST = '/offline/class-4/math/multiplication';

    private string $manifest;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Vite::useHotFile(storage_path('framework/testing/no-vite-hot-file'));

        // A built site's Vite manifest, so the tests never depend on npm run build.
        $this->manifest = tempnam(sys_get_temp_dir(), 'vite');
        file_put_contents($this->manifest, (string) json_encode([
            'resources/css/app.css' => ['file' => 'assets/app-1.css', 'isEntry' => true, 'assets' => ['assets/signs-1.woff2']],
            'resources/js/offline.js' => ['file' => 'assets/offline-1.js', 'isEntry' => true, 'imports' => ['_shared-1.js']],
            '_shared-1.js' => ['file' => 'assets/shared-1.js'],
            'resources/js/practice.js' => ['file' => 'assets/practice-1.js', 'isEntry' => true],
            'resources/js/progress.js' => ['file' => 'assets/progress-1.js', 'isEntry' => true, 'imports' => ['_shared-1.js']],
            'resources/js/app.js' => ['file' => 'assets/app-1.js', 'isEntry' => true],
        ]));
        $this->app->instance(OfflineAssets::class, new OfflineAssets($this->manifest));
    }

    protected function tearDown(): void
    {
        @unlink($this->manifest);
        parent::tearDown();
    }

    private const ASSETS = [
        '/build/assets/app-1.css',
        '/build/assets/offline-1.js',
        '/build/assets/practice-1.js',
        '/build/assets/progress-1.js',
        '/build/assets/shared-1.js',
        '/build/assets/signs-1.woff2',
    ];

    public function test_the_site_can_be_installed(): void
    {
        $response = $this->get('/manifest.webmanifest')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/manifest+json')
            ->assertJson([
                'name' => config('app.name'),
                'lang' => 'bn',
                'start_url' => '/',
                'scope' => '/',
                'display' => 'standalone',
            ]);
        $this->assertNoCookies($response);

        foreach ($response->json('icons') as $icon) {
            $this->assertFileExists(public_path(ltrim($icon['src'], '/')));
            [$width, $height] = (array) getimagesize(public_path(ltrim($icon['src'], '/')));
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }
        $this->assertContains('maskable', array_column($response->json('icons'), 'purpose'));
        $this->assertFileExists(public_path('icons/baghu-180.png'));
    }

    public function test_public_pages_link_the_manifest_and_the_worker(): void
    {
        $this->withoutVite();

        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="manifest" href="/manifest.webmanifest">', false)
            ->assertSee('data-worker="/service-worker"', false);
    }

    public function test_the_worker_keeps_the_built_files_and_is_never_cached(): void
    {
        $response = $this->get('/service-worker')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/javascript; charset=utf-8')
            ->assertHeader('Content-Security-Policy', StrictContentSecurityPolicy::POLICY);

        $this->assertNoCookies($response);
        $this->assertStringContainsString('no-cache', (string) $response->headers->get('Cache-Control'));
        $this->assertStringNotContainsString('max-age', (string) $response->headers->get('Cache-Control'));

        $body = (string) $response->getContent();
        $this->assertMatchesRegularExpression('/^const SHELL = (\{.*\});\n/', $body);
        preg_match('/^const SHELL = (\{.*\});\n/', $body, $match);
        $shell = json_decode($match[1], true);
        $this->assertSame('/offline', $shell['offline']);
        $this->assertSame(self::ASSETS, $shell['assets']);
        $this->assertStringContainsString("self.addEventListener('fetch'", $body);
    }

    public function test_a_new_build_gives_a_new_worker_version(): void
    {
        $first = $this->get('/service-worker')->getContent();

        file_put_contents($this->manifest, (string) json_encode([
            'resources/css/app.css' => ['file' => 'assets/app-2.css', 'isEntry' => true],
        ]));

        $this->assertNotSame($first, $this->get('/service-worker')->getContent());
    }

    public function test_the_offline_page_lists_saved_chapters_without_internet(): void
    {
        $this->withoutVite();

        $response = $this->get('/offline')
            ->assertOk()
            ->assertSee(__('offline.title'))
            ->assertSee(__('offline.saved_heading'))
            ->assertSee('data-saved-chapters', false)
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
        $this->assertNoCookies($response);
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
    }

    public function test_a_chapter_lists_what_to_keep(): void
    {
        $response = $this->get(self::LIST)->assertOk();
        $this->assertNoCookies($response);

        $response->assertExactJson([
            'title' => Lesson::where('slug', 'equal-groups')->sole()->chapter->title,
            'url' => self::CHAPTER,
            'pages' => [
                '/',
                '/class-4/math',
                self::CHAPTER,
                self::CHAPTER.'/equal-groups',
                self::CHAPTER.'/24-times-3',
            ],
            'audio' => [...$this->audioOn('equal-groups'), ...$this->audioOn('24-times-3')],
            'assets' => self::ASSETS,
        ]);
        $this->assertCount(5, $response->json('audio'));

        // Every listed file opens for a child, so the phone can keep it.
        foreach ([...$response->json('pages'), ...$response->json('audio')] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_a_subject_with_a_hyphen_in_its_name_can_be_kept_too(): void
    {
        $unit = Chapter::query()->where('slug', 'kinds-of-nouns')->sole();
        app(ImportLesson::class)->handle($unit, LessonKind::Lesson, 'nouns', 'Nouns', 1, [['type' => 'story', 'content' => ['text' => 'A cat sat.']]]);
        app(PublishLesson::class)->handle(User::factory()->reviewer()->create(), Lesson::where('slug', 'nouns')->sole());

        $chapter = '/class-4/english-grammar/kinds-of-nouns';
        $this->get('/offline'.$chapter)->assertOk()
            ->assertJsonPath('url', $chapter)
            ->assertJsonPath('pages', ['/', '/class-4/english-grammar', $chapter, $chapter.'/nouns']);
    }

    public function test_the_quiz_is_not_kept_because_the_server_scores_it(): void
    {
        $this->assertNotContains(self::CHAPTER.'/quiz', $this->get(self::LIST)->json('pages'));
    }

    public function test_unpublished_lessons_and_their_audio_are_not_listed(): void
    {
        app(UnpublishLesson::class)->handle(User::factory()->reviewer()->create(), Lesson::where('slug', 'equal-groups')->sole());

        $response = $this->get(self::LIST)->assertOk();

        $this->assertSame(['/', '/class-4/math', self::CHAPTER, self::CHAPTER.'/24-times-3'], $response->json('pages'));
        $this->assertSame($this->audioOn('24-times-3'), $response->json('audio'));
    }

    public function test_unknown_or_empty_chapters_have_no_list(): void
    {
        $this->withoutVite();
        $this->get('/offline/class-4/math/no-such-chapter')->assertNotFound();
        $this->get('/offline/class-9/math/multiplication')->assertNotFound();

        $reviewer = User::factory()->reviewer()->create();
        Lesson::where('kind', 'lesson')->whereNotNull('published_version_id')->get()
            ->each(fn (Lesson $lesson) => app(UnpublishLesson::class)->handle($reviewer, $lesson));

        $this->get(self::LIST)->assertNotFound();
    }

    public function test_the_chapter_page_offers_to_keep_the_chapter(): void
    {
        $this->withoutVite();

        $this->get(self::CHAPTER)
            ->assertOk()
            ->assertSee('data-offline-chapter hidden', false)
            ->assertSee('data-path="'.self::CHAPTER.'"', false)
            ->assertSee('data-list="'.self::LIST.'"', false)
            ->assertSee(__('offline.save'))
            ->assertSee(__('offline.remove'));
    }

    public function test_without_a_build_there_is_nothing_to_keep(): void
    {
        $this->assertSame([], (new OfflineAssets('/no/such/manifest.json'))->urls());
    }

    /**
     * The clips a lesson page plays, as site-relative URLs.
     *
     * @return list<string>
     */
    private function audioOn(string $lesson): array
    {
        preg_match_all('#<audio [^>]*src="https?://[^/"]+(/audio/[0-9a-f]{64}\.mp3)"#', (string) $this->get(self::CHAPTER.'/'.$lesson)->getContent(), $matches);

        return array_values(array_unique($matches[1]));
    }

    /**
     * @param  TestResponse<Response>  $response
     */
    private function assertNoCookies(TestResponse $response): void
    {
        $this->assertSame([], $response->headers->getCookies());
    }
}

<?php

namespace Tests\Feature\Content;

use App\Actions\Lessons\PublishLesson;
use App\Actions\Lessons\SaveLesson;
use App\Enums\LessonStatus;
use App\Enums\ReviewAction;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Models\AuditLog;
use App\Models\ContentReview;
use App\Models\Lesson;
use App\Models\Media;
use App\Models\User;
use App\Support\LessonClips;
use App\Support\LessonFile;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\SampleMultiplicationChapterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;
use Tests\TestCase;

class ImportLessonsTest extends TestCase
{
    use RefreshDatabase;

    private string $folder;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->folder = sys_get_temp_dir().'/shishupath-import-'.bin2hex(random_bytes(6));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_the_real_files_wait_for_review_and_nothing_goes_live(): void
    {
        $live = Lesson::query()->live()->count();
        $this->artisan('shishupath:import-lessons')->assertSuccessful();

        $imported = Lesson::query()->where('status', LessonStatus::InReview)->get();
        $files = [...LessonFile::paths(database_path('content/class-4/math')), ...LessonFile::paths(database_path('content/class-4/english')), ...LessonFile::paths(database_path('content/class-4/english-grammar'))];
        $this->assertCount(count($files), $imported);
        $this->assertSame($live, Lesson::query()->live()->count());
        $this->withoutVite()->get('/class-4/math/division')->assertNotFound();
        $this->get('/class-4/math/addition-and-subtraction')->assertNotFound();
        $this->get('/class-4/english/the-little-doctor')->assertNotFound();
        $this->get('/class-4/english-grammar/kinds-of-nouns')->assertNotFound();

        foreach ($imported as $lesson) {
            $this->assertNull($lesson->updated_by);
            $this->assertSame(ReviewAction::Submitted, $lesson->reviews()->sole()->action);
            $stored = (string) json_encode($lesson->blocks()->pluck('content'));
            $this->assertStringNotContainsString('"check"', $stored);
            $this->assertStringNotContainsString('"false"', $stored);
        }
    }

    public function test_importing_twice_changes_nothing(): void
    {
        $this->artisan('shishupath:import-lessons')->assertSuccessful();
        $before = [Lesson::count(), ContentReview::count(), AuditLog::count()];

        $this->artisan('shishupath:import-lessons')->assertSuccessful();

        $this->assertSame($before, [Lesson::count(), ContentReview::count(), AuditLog::count()]);
    }

    public function test_a_dry_run_saves_nothing(): void
    {
        $before = [Lesson::count(), AuditLog::count()];

        $this->artisan('shishupath:import-lessons', ['--dry-run' => true])->assertSuccessful();

        $this->assertSame($before, [Lesson::count(), AuditLog::count()]);
    }

    public function test_a_corrected_file_goes_back_to_review_and_the_live_version_stays(): void
    {
        $this->write('division/01-first.json', 'পুরোনো গল্প');
        $lesson = $this->import('first');
        app(PublishLesson::class)->handle(User::factory()->reviewer()->create(), $lesson);

        $this->write('division/01-first.json', 'নতুন গল্প');
        $lesson = $this->import('first');

        $this->assertSame(LessonStatus::InReview, $lesson->status);
        $this->assertSame('নতুন গল্প', $lesson->blocks()->sole()->content['text']);
        $this->assertSame('পুরোনো গল্প', $lesson->publishedVersion->blocks[0]['content']['text']);
    }

    public function test_a_lesson_edited_by_staff_is_never_overwritten(): void
    {
        $this->write('division/01-first.json', 'ফাইলের গল্প');
        $lesson = $this->import('first');
        app(SaveLesson::class)->handle(User::factory()->editor()->create(), $lesson, ['title' => 'কর্মীর শিরোনাম'], [
            ['type' => 'story', 'data' => ['text' => 'কর্মীর গল্প']],
        ]);

        $this->write('division/01-first.json', 'আরেকটি গল্প');
        $lesson = $this->import('first');

        $this->assertSame('কর্মীর শিরোনাম', $lesson->title);
        $this->assertSame('কর্মীর গল্প', $lesson->blocks()->sole()->content['text']);
        $this->assertStringContainsString(__('ops.import.skipped'), Artisan::output());
    }

    public function test_one_bad_file_stops_the_whole_import(): void
    {
        $before = Lesson::count();
        $bad = [
            'division/02-broken.json' => '{',
            'division/02-no-title.json' => '{"blocks": [{"type": "story", "content": {"text": "x"}}]}',
            'division/02-empty-story.json' => '{"title": "x", "blocks": [{"type": "story", "content": {}}]}',
            'division/no-number.json' => '{"title": "x", "blocks": [{"type": "story", "content": {"text": "x"}}]}',
            'no-such-chapter/01-lesson.json' => '{"title": "x", "blocks": [{"type": "story", "content": {"text": "x"}}]}',
        ];

        foreach ($bad as $name => $json) {
            File::deleteDirectory($this->folder);
            $this->write('division/01-good.json', 'ভালো গল্প');
            $path = $this->folder.'/class-4/math/'.$name;
            File::ensureDirectoryExists(dirname($path));
            File::put($path, $json);

            $this->assertSame(1, Artisan::call('shishupath:import-lessons', ['--path' => $this->folder]), $name);
            $this->assertStringContainsString(basename($name, '.json') === '01-lesson' ? 'no-such-chapter' : $name, Artisan::output());
            $this->assertSame($before, Lesson::count(), $name);
        }
    }

    public function test_a_clip_next_to_the_file_is_stored_once_and_put_on_its_line(): void
    {
        $unit = $this->folder.'/class-4/english/my-family';
        File::ensureDirectoryExists($unit.'/audio');
        $clip = (string) file_get_contents(database_path('seeders/audio/times.mp3'));
        File::put(LessonClips::path($unit, 'This is my mother.'), $clip);
        File::put($unit.'/01-family-words.json', (string) json_encode(['title' => 'Family Words', 'blocks' => [
            ['type' => 'audio', 'content' => ['lines' => [
                ['en' => 'This is my mother.', 'bn' => 'ইনি আমার মা।'],
                ['en' => 'This is my father.', 'bn' => 'ইনি আমার বাবা।'],
            ]]],
        ]]));

        $lesson = $this->import('family-words');

        $lines = $lesson->blocks()->sole()->content['lines'];
        $this->assertSame(Media::query()->where('sha256', hash('sha256', $clip))->sole()->id, $lines[0]['audio']);
        $this->assertArrayNotHasKey('audio', $lines[1]);
        $this->assertStringContainsString(__('ops.import.no_clip', ['count' => 1]), Artisan::output());

        $this->import('family-words');
        $this->assertStringContainsString(__('ops.import.unchanged'), Artisan::output());
        $this->assertSame(1, Media::query()->where('sha256', hash('sha256', $clip))->count());
    }

    public function test_the_only_admin_can_publish_an_imported_lesson_without_the_exception(): void
    {
        $this->write('division/01-first.json', 'গল্প');
        $lesson = $this->import('first');

        app(PublishLesson::class)->handle(User::factory()->admin()->create(), $lesson);

        $this->assertSame(ReviewAction::Published, $lesson->reviews()->first()?->action);
    }

    public function test_every_imported_lesson_opens_in_the_editor_and_saves_unchanged(): void
    {
        $this->artisan('shishupath:import-lessons')->assertSuccessful();
        $this->actingAs(User::factory()->editor()->create());

        foreach (Lesson::query()->where('status', LessonStatus::InReview)->get() as $lesson) {
            Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
                ->call('save')
                ->assertHasNoFormErrors();

            $this->assertNull($lesson->refresh()->updated_by, $lesson->slug.' changed by saving it unchanged.');
        }
    }

    public function test_every_imported_page_loads_and_stays_light(): void
    {
        $this->artisan('shishupath:import-lessons')->assertSuccessful();
        $this->withoutVite();
        $assets = array_sum(array_map(filesize(...), glob(public_path('build/assets/*')) ?: []));

        foreach (Lesson::query()->where('status', LessonStatus::InReview)->get() as $lesson) {
            app(PublishLesson::class)->asSystem($lesson);
        }

        foreach (Lesson::query()->with('chapter.course.subject')->get() as $lesson) {
            $html = (string) $this->get("/class-4/{$lesson->chapter->course->subject->slug}/{$lesson->chapter->slug}/{$lesson->slug}")->assertOk()->getContent();
            $this->assertLessThan(150 * 1024, strlen($html) + $assets, $lesson->slug);
        }
    }

    public function test_the_sample_seeder_keeps_staff_edits(): void
    {
        $lesson = Lesson::query()->where('slug', 'equal-groups')->firstOrFail();
        app(SaveLesson::class)->handle(User::factory()->editor()->create(), $lesson, ['title' => 'কর্মীর শিরোনাম'], [
            ['type' => 'story', 'data' => ['text' => 'কর্মীর গল্প']],
        ]);

        $this->seed(SampleMultiplicationChapterSeeder::class);

        $this->assertSame('কর্মীর শিরোনাম', $lesson->refresh()->title);
        $this->assertSame('কর্মীর গল্প', $lesson->blocks()->sole()->content['text']);
    }

    private function write(string $name, string $story): void
    {
        $path = $this->folder.'/class-4/math/'.$name;
        File::ensureDirectoryExists(dirname($path));
        File::put($path, (string) json_encode(['title' => 'পাঠ', 'blocks' => [['type' => 'story', 'content' => ['text' => $story]]]]));
    }

    private function import(string $slug): Lesson
    {
        $this->assertSame(0, Artisan::call('shishupath:import-lessons', ['--path' => $this->folder]));

        return Lesson::query()->where('slug', $slug)->firstOrFail();
    }
}

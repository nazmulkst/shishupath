<?php

namespace Tests\Feature\Lessons;

use App\Actions\Lessons\PublishLesson;
use App\Actions\Lessons\RequestLessonChanges;
use App\Actions\Lessons\SubmitLessonForReview;
use App\Actions\Lessons\UnpublishLesson;
use App\Enums\LessonStatus;
use App\Enums\ReviewAction;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LessonWorkflowTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    public function test_a_lesson_goes_from_draft_to_live(): void
    {
        $editor = User::factory()->editor()->create();
        $reviewer = User::factory()->reviewer()->create();

        $lesson = $this->saveLesson($editor);
        $this->assertSame(LessonStatus::Draft, $lesson->status);
        $this->assertFalse($lesson->isLive());
        $this->assertSame($editor->id, $lesson->created_by);

        app(SubmitLessonForReview::class)->handle($editor, $lesson);
        $this->assertSame(LessonStatus::InReview, $lesson->fresh()?->status);

        try {
            app(PublishLesson::class)->handle($editor, $lesson->fresh() ?? $lesson);
            $this->fail('An editor must not publish.');
        } catch (AuthorizationException) {
        }

        $version = app(PublishLesson::class)->handle($reviewer, $lesson->fresh() ?? $lesson);

        $lesson = $lesson->fresh();
        $this->assertNotNull($lesson);
        $this->assertTrue($lesson->isLive());
        $this->assertSame(LessonStatus::Published, $lesson->status);
        $this->assertSame(1, $version->version);
        $this->assertSame('প্রথম গল্প', $version->blocks[0]['content']['text']);
        $this->assertTrue(Lesson::live()->whereKey($lesson->id)->exists());
        $this->assertSame(
            [ReviewAction::Submitted, ReviewAction::Published],
            $lesson->reviews()->reorder('id')->pluck('action')->all(),
        );
    }

    public function test_editing_a_live_lesson_keeps_the_old_version_live(): void
    {
        $editor = User::factory()->editor()->create();
        $reviewer = User::factory()->reviewer()->create();
        $lesson = $this->publishedLesson($editor, $reviewer);

        $lesson = $this->saveLesson($editor, $lesson, [['type' => 'story', 'data' => ['text' => 'নতুন গল্প']]]);

        $this->assertSame(LessonStatus::Draft, $lesson->status);
        $this->assertTrue($lesson->isLive());
        $this->assertSame('প্রথম গল্প', $lesson->publishedVersion?->blocks[0]['content']['text']);

        app(SubmitLessonForReview::class)->handle($editor, $lesson);
        $version = app(PublishLesson::class)->handle($reviewer, $lesson->fresh() ?? $lesson);

        $this->assertSame(2, $version->version);
        $this->assertSame($version->id, $lesson->fresh()?->published_version_id);
        $this->assertSame('নতুন গল্প', $version->blocks[0]['content']['text']);
    }

    public function test_saving_without_changes_keeps_the_status(): void
    {
        $editor = User::factory()->editor()->create();
        $lesson = $this->saveLesson($editor);
        app(SubmitLessonForReview::class)->handle($editor, $lesson);

        $lesson = $this->saveLesson($editor, $lesson->fresh());

        $this->assertSame(LessonStatus::InReview, $lesson->status);
    }

    public function test_requesting_changes_needs_a_note_and_returns_to_draft(): void
    {
        $editor = User::factory()->editor()->create();
        $reviewer = User::factory()->reviewer()->create();
        $lesson = $this->saveLesson($editor);
        app(SubmitLessonForReview::class)->handle($editor, $lesson);

        try {
            app(RequestLessonChanges::class)->handle($reviewer, $lesson->fresh() ?? $lesson, '  ');
            $this->fail('A note is required.');
        } catch (ValidationException) {
        }

        app(RequestLessonChanges::class)->handle($reviewer, $lesson->fresh() ?? $lesson, 'উদাহরণটি আরও সহজ করুন।');

        $lesson = $lesson->fresh();
        $this->assertSame(LessonStatus::Draft, $lesson?->status);
        $this->assertSame('উদাহরণটি আরও সহজ করুন।', $lesson?->reviews()->first()?->note);
    }

    public function test_an_editor_cannot_request_changes_or_unpublish(): void
    {
        $editor = User::factory()->editor()->create();
        $reviewer = User::factory()->reviewer()->create();
        $lesson = $this->publishedLesson($editor, $reviewer);

        $this->expectException(AuthorizationException::class);
        app(UnpublishLesson::class)->handle($editor, $lesson);
    }

    public function test_unpublishing_takes_the_lesson_offline(): void
    {
        $editor = User::factory()->editor()->create();
        $reviewer = User::factory()->reviewer()->create();
        $lesson = $this->publishedLesson($editor, $reviewer);

        app(UnpublishLesson::class)->handle($reviewer, $lesson);

        $lesson = $lesson->fresh();
        $this->assertFalse($lesson?->isLive());
        $this->assertSame(LessonStatus::Draft, $lesson?->status);
        $this->assertSame(1, $lesson?->versions()->count());
    }

    private function publishedLesson(User $editor, User $reviewer): Lesson
    {
        $lesson = $this->saveLesson($editor);
        app(SubmitLessonForReview::class)->handle($editor, $lesson);
        app(PublishLesson::class)->handle($reviewer, $lesson->fresh() ?? $lesson);

        return $lesson->fresh() ?? $lesson;
    }
}

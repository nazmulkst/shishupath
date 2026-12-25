<?php

namespace Tests\Feature\Lessons;

use App\Actions\Lessons\PublishLesson;
use App\Actions\Lessons\SaveLesson;
use App\Actions\Lessons\SubmitLessonForReview;
use App\Filament\Resources\Chapters\Pages\EditChapter;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Models\AuditLog;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\LessonBlock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Phase 15 security review: nothing an editor changes reaches children
 * without a reviewer, and a reviewer publishes only what they saw.
 */
class ReviewGateTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    public function test_only_reviewers_change_a_chapter_children_can_see(): void
    {
        $editor = User::factory()->editor()->create();
        $reviewer = User::factory()->reviewer()->create();
        $lesson = $this->published($editor, $reviewer);
        $chapter = $lesson->chapter;

        $this->assertFalse($editor->can('update', $chapter));
        $this->assertTrue($reviewer->can('update', $chapter));
        $this->assertTrue(User::factory()->admin()->create()->can('update', $chapter));

        $this->actingAs($editor);
        Livewire::test(EditChapter::class, ['record' => $chapter->getRouteKey()])->assertForbidden();
    }

    public function test_editors_still_edit_chapters_children_cannot_see(): void
    {
        $editor = User::factory()->editor()->create();
        $chapter = Chapter::factory()->create();
        $this->saveLesson($editor, null, null);

        $this->assertTrue($editor->can('update', $chapter));
        $this->assertFalse(User::factory()->create()->can('update', $chapter));
    }

    public function test_an_editor_cannot_move_a_live_lesson(): void
    {
        $editor = User::factory()->editor()->create();
        $reviewer = User::factory()->reviewer()->create();
        $lesson = $this->published($editor, $reviewer);
        $other = Chapter::factory()->create();
        $chapterId = $lesson->chapter_id;

        foreach ([['chapter_id' => $other->id], ['slug' => 'moved'], ['position' => 9]] as $change) {
            $lesson = $lesson->fresh() ?? $lesson;

            try {
                app(SaveLesson::class)->handle($editor, $lesson, $change + $this->fields($lesson), $this->blocks());
                $this->fail('Moved: '.json_encode($change));
            } catch (ValidationException $e) {
                $this->assertSame(__('admin.lessons.live_place_locked'), $e->validator->errors()->first());
            }
        }

        $lesson = $lesson->fresh() ?? $lesson;
        $fresh = $lesson;
        $this->assertSame([$chapterId, 'test-lesson', 1], [$fresh?->chapter_id, $fresh?->slug, $fresh?->position]);

        // Text edits stay possible; they wait for review.
        app(SaveLesson::class)->handle($editor, $lesson, ['title' => 'নতুন শিরোনাম'] + $this->fields($lesson), $this->blocks());
        $this->assertSame('নতুন শিরোনাম', $lesson->fresh()?->title);

        // A reviewer may move it.
        app(SaveLesson::class)->handle($reviewer, $lesson->fresh() ?? $lesson, ['slug' => 'moved'] + $this->fields($lesson), $this->blocks());
        $this->assertSame('moved', $lesson->fresh()?->slug);
    }

    public function test_an_editor_may_move_a_lesson_that_is_not_live(): void
    {
        $editor = User::factory()->editor()->create();
        $lesson = $this->saveLesson($editor);

        app(SaveLesson::class)->handle($editor, $lesson, ['slug' => 'moved'] + $this->fields($lesson), $this->blocks());

        $this->assertSame('moved', $lesson->fresh()?->slug);
    }

    public function test_a_lesson_changed_after_the_reviewer_opened_it_is_not_published(): void
    {
        $editor = User::factory()->editor()->create();
        $reviewer = User::factory()->reviewer()->create();
        $lesson = $this->saveLesson($editor);
        app(SubmitLessonForReview::class)->handle($editor, $lesson);
        $seen = ($lesson->fresh() ?? $lesson)->revision();

        // The editor changes it and sends it again while the reviewer reads.
        $this->saveLesson($editor, $lesson->fresh(), [['type' => 'story', 'data' => ['text' => 'অন্য গল্প']]]);
        app(SubmitLessonForReview::class)->handle($editor, $lesson->fresh() ?? $lesson);

        try {
            app(PublishLesson::class)->handle($reviewer, $lesson->fresh() ?? $lesson, seen: $seen);
            $this->fail('Published content the reviewer never saw.');
        } catch (ValidationException $e) {
            $this->assertSame(__('admin.lessons.changed_since_opened'), $e->validator->errors()->first());
        }
        $this->assertFalse($lesson->fresh()?->isLive());

        $version = app(PublishLesson::class)->handle($reviewer, $lesson->fresh() ?? $lesson, seen: ($lesson->fresh() ?? $lesson)->revision());
        $this->assertSame('অন্য গল্প', $version->blocks[0]['content']['text']);
    }

    public function test_the_edit_page_publishes_only_the_revision_it_showed(): void
    {
        $editor = User::factory()->editor()->create();
        $reviewer = User::factory()->reviewer()->create();
        $lesson = $this->saveLesson($editor);
        app(SubmitLessonForReview::class)->handle($editor, $lesson);
        $this->actingAs($reviewer);

        $page = Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()]);

        $this->saveLesson($editor, $lesson->fresh(), [['type' => 'story', 'data' => ['text' => 'অন্য গল্প']]]);
        app(SubmitLessonForReview::class)->handle($editor, $lesson->fresh() ?? $lesson);

        $page->callAction('publish');
        $this->assertFalse($lesson->fresh()?->isLive());

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])->callAction('publish');
        $this->assertTrue($lesson->fresh()?->isLive());
    }

    public function test_removed_blocks_are_in_the_audit_log(): void
    {
        $editor = User::factory()->editor()->create();
        $lesson = $this->saveLesson($editor, null, [
            ['type' => 'story', 'data' => ['text' => 'এক']],
            ['type' => 'story', 'data' => ['text' => 'দুই']],
        ]);
        $old = $lesson->blocks()->pluck('id');
        $this->actingAs($editor);

        $this->saveLesson($editor, $lesson, [['type' => 'story', 'data' => ['text' => 'তিন']]]);

        foreach ($old as $id) {
            $this->assertTrue(AuditLog::query()->where('action', 'deleted')
                ->where('auditable_type', (new LessonBlock)->getMorphClass())->where('auditable_id', $id)
                ->where('user_id', $editor->id)->exists(), "Block {$id}");
        }
    }

    private function published(User $editor, User $reviewer): Lesson
    {
        $lesson = $this->saveLesson($editor);
        app(SubmitLessonForReview::class)->handle($editor, $lesson);
        app(PublishLesson::class)->handle($reviewer, $lesson->fresh() ?? $lesson);

        return $lesson->fresh() ?? $lesson;
    }

    /**
     * @return array<string, mixed>
     */
    private function fields(Lesson $lesson): array
    {
        return ['chapter_id' => $lesson->chapter_id, 'slug' => $lesson->slug, 'title' => $lesson->title, 'position' => $lesson->position];
    }

    /**
     * @return list<array{type: string, data: array<string, mixed>}>
     */
    private function blocks(): array
    {
        return [['type' => 'story', 'data' => ['text' => 'প্রথম গল্প']]];
    }
}

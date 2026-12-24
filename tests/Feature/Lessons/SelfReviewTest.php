<?php

namespace Tests\Feature\Lessons;

use App\Actions\Lessons\PublishLesson;
use App\Actions\Lessons\SubmitLessonForReview;
use App\Enums\ReviewAction;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SelfReviewTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    public function test_a_reviewer_cannot_publish_their_own_last_edit(): void
    {
        $reviewer = User::factory()->reviewer()->create();
        User::factory()->admin()->create();
        $lesson = $this->saveLesson($reviewer);
        app(SubmitLessonForReview::class)->handle($reviewer, $lesson);

        $this->expectException(AuthorizationException::class);
        app(PublishLesson::class)->handle($reviewer, $lesson->fresh() ?? $lesson);
    }

    public function test_another_reviewer_can_publish_it(): void
    {
        $author = User::factory()->reviewer()->create();
        $other = User::factory()->reviewer()->create();
        $lesson = $this->saveLesson($author);
        app(SubmitLessonForReview::class)->handle($author, $lesson);

        app(PublishLesson::class)->handle($other, $lesson->fresh() ?? $lesson);

        $this->assertTrue($lesson->fresh()?->isLive());
    }

    public function test_the_only_admin_may_publish_their_own_edit_and_it_is_logged(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->editor()->create();
        $lesson = $this->saveLesson($admin);
        app(SubmitLessonForReview::class)->handle($admin, $lesson);

        app(PublishLesson::class)->handle($admin, $lesson->fresh() ?? $lesson);

        $this->assertTrue($lesson->fresh()?->isLive());
        $this->assertSame(ReviewAction::SelfPublishOverride, $lesson->reviews()->first()?->action);
    }

    public function test_an_admin_cannot_self_publish_when_a_reviewer_exists(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->reviewer()->create();
        $lesson = $this->saveLesson($admin);
        app(SubmitLessonForReview::class)->handle($admin, $lesson);

        $this->expectException(AuthorizationException::class);
        app(PublishLesson::class)->handle($admin, $lesson->fresh() ?? $lesson);
    }
}

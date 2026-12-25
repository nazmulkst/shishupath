<?php

namespace Tests\Feature\Progress;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Progress belongs to one child, and only that child's parent sees or adds it.
 */
class ProgressOwnershipTest extends TestCase
{
    use ProgressConcerns;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedChapter();
        $this->withoutVite();
    }

    public function test_a_parent_cannot_see_or_add_to_another_parents_child(): void
    {
        $theirs = $this->childOf($this->parentWithConsent());
        $this->actingAs($this->parentWithConsent());

        $this->get("/parent/children/{$theirs->id}/progress")->assertNotFound();
        $this->sendProgress($theirs, [$this->lessonItem($this->lesson())], [$this->attemptItem()])->assertNotFound();

        $this->assertSame(0, $theirs->lessonProgress()->count());
        $this->assertSame(0, $theirs->attempts()->count());
    }

    public function test_an_attempt_is_shown_only_under_its_own_child(): void
    {
        $parent = $this->parentWithConsent();
        $mine = $this->childOf($parent);
        $sibling = $this->childOf($parent);
        $other = $this->childOf($this->parentWithConsent());

        $this->actingAs($other->user)->sendProgress($other, attempts: [$this->attemptItem()])->assertOk();
        $this->actingAs($parent)->sendProgress($sibling, attempts: [$this->attemptItem()])->assertOk();
        $othersAttempt = $other->attempts()->sole();
        $siblingsAttempt = $sibling->attempts()->sole();

        $this->get("/parent/children/{$sibling->id}/attempts/{$siblingsAttempt->id}")->assertOk();
        $this->get("/parent/children/{$mine->id}/attempts/{$siblingsAttempt->id}")->assertNotFound();
        $this->get("/parent/children/{$mine->id}/attempts/{$othersAttempt->id}")->assertNotFound();
        $this->get("/parent/children/{$other->id}/attempts/{$othersAttempt->id}")->assertNotFound();
    }

    public function test_guests_and_staff_cannot_reach_progress(): void
    {
        $child = $this->childOf($this->parentWithConsent());
        $this->sendProgress($child, attempts: [$this->attemptItem()])->assertUnauthorized();
        $this->get("/parent/children/{$child->id}/progress")->assertRedirect('/login');

        foreach (['admin', 'reviewer', 'editor'] as $role) {
            $staff = User::factory()->{$role}()->create();
            $this->actingAs($staff)->get("/parent/children/{$child->id}/progress")->assertRedirect('/admin');
            $this->sendProgress($child, attempts: [$this->attemptItem()])->assertRedirect('/admin');
            $this->assertFalse($staff->can('view', $child));
        }

        $this->assertSame(0, $child->attempts()->count());
    }

    public function test_without_consent_nothing_is_added(): void
    {
        $parent = $this->parentWithConsent();
        $child = $this->childOf($parent);
        $parent->consents()->update(['withdrawn_at' => now()]);

        $this->actingAs($parent)->sendProgress($child, [$this->lessonItem($this->lesson())])->assertForbidden();
        $this->assertSame(0, $child->lessonProgress()->count());
    }

    public function test_deleting_a_child_deletes_its_progress(): void
    {
        $parent = $this->parentWithConsent();
        $child = $this->childOf($parent);
        $kept = $this->childOf($this->parentWithConsent());
        $this->actingAs($kept->user)->sendProgress($kept, [$this->lessonItem($this->lesson())], [$this->attemptItem()]);
        $this->actingAs($parent)->sendProgress($child, [$this->lessonItem($this->lesson())], [$this->attemptItem()])->assertOk();

        $this->delete("/parent/children/{$child->id}")->assertRedirect('/parent');

        $this->assertDatabaseCount('lesson_progress', 1);
        $this->assertDatabaseCount('quiz_attempts', 1);
        $this->assertDatabaseCount('attempt_answers', 5);
    }

    public function test_withdrawing_consent_or_deleting_the_account_deletes_progress(): void
    {
        $parent = $this->parentWithConsent();
        $this->actingAs($parent)->sendProgress($this->childOf($parent), [$this->lessonItem($this->lesson())], [$this->attemptItem()]);
        $this->delete('/parent/consent', ['confirm' => '1']);
        $this->assertDatabaseCount('quiz_attempts', 0);
        $this->assertDatabaseCount('lesson_progress', 0);

        $parent = $this->parentWithConsent();
        $this->actingAs($parent)->sendProgress($this->childOf($parent), [$this->lessonItem($this->lesson())], [$this->attemptItem()]);
        $this->delete('/parent', ['confirm' => '1', 'password' => 'password']);
        $this->assertDatabaseCount('quiz_attempts', 0);
        $this->assertDatabaseCount('attempt_answers', 0);
        $this->assertDatabaseCount('lesson_progress', 0);
    }
}

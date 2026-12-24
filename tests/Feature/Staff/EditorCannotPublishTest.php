<?php

namespace Tests\Feature\Staff;

use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class EditorCannotPublishTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_editor_cannot_publish_a_lesson(): void
    {
        $lesson = Lesson::factory()->inReview()->create();

        $this->assertTrue(Gate::forUser(User::factory()->editor()->create())->denies('publish', $lesson));
    }

    public function test_reviewers_and_admins_can_publish_a_lesson(): void
    {
        $lesson = Lesson::factory()->inReview()->create();

        $this->assertTrue(Gate::forUser(User::factory()->reviewer()->create())->allows('publish', $lesson));
        $this->assertTrue(Gate::forUser(User::factory()->admin()->create())->allows('publish', $lesson));
    }

    public function test_a_user_without_a_role_cannot_touch_lessons(): void
    {
        $lesson = Lesson::factory()->inReview()->create();
        $gate = Gate::forUser(User::factory()->create());

        $this->assertTrue($gate->denies('publish', $lesson));
        $this->assertTrue($gate->denies('update', $lesson));
        $this->assertTrue($gate->denies('viewAny', Lesson::class));
    }

    public function test_only_admins_can_delete_a_lesson(): void
    {
        $lesson = Lesson::factory()->inReview()->create();

        $this->assertTrue(Gate::forUser(User::factory()->admin()->create())->allows('delete', $lesson));
        $this->assertTrue(Gate::forUser(User::factory()->reviewer()->create())->denies('delete', $lesson));
        $this->assertTrue(Gate::forUser(User::factory()->editor()->create())->denies('delete', $lesson));
    }
}

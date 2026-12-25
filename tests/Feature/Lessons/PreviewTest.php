<?php

namespace Tests\Feature\Lessons;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PreviewTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    public function test_staff_see_the_draft_working_copy(): void
    {
        $editor = User::factory()->editor()->create();
        $lesson = $this->saveLesson($editor);
        $this->withoutVite();

        $this->actingAs($editor)
            ->get("/admin/lessons/{$lesson->id}/preview")
            ->assertOk()
            ->assertSee(__('admin.lessons.preview_banner'))
            ->assertSee('প্রথম গল্প')
            ->assertSee('noindex', false);
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $lesson = $this->saveLesson(User::factory()->editor()->create());

        $this->get("/admin/lessons/{$lesson->id}/preview")->assertRedirect('/admin/login');
    }

    public function test_a_user_without_a_role_is_forbidden(): void
    {
        $lesson = $this->saveLesson(User::factory()->editor()->create());

        $this->actingAs(User::factory()->create())
            ->get("/admin/lessons/{$lesson->id}/preview")
            ->assertForbidden();
    }

    public function test_a_reviewer_without_an_app_code_must_set_one_up(): void
    {
        $lesson = $this->saveLesson(User::factory()->editor()->create());

        $this->actingAs(User::factory()->reviewer()->withoutMfa()->create())
            ->get("/admin/lessons/{$lesson->id}/preview")
            ->assertRedirect('/admin/multi-factor-authentication/set-up');
    }

    public function test_practice_in_the_preview_checks_the_draft_with_a_csrf_token(): void
    {
        $editor = User::factory()->editor()->create();
        $lesson = $this->saveLesson($editor, blocks: [['type' => 'practice', 'data' => ['questions' => [[
            'kind' => 'number',
            'prompt' => '২ × ৩ = কত?',
            'answer' => '6',
            'hint' => '২ তিনবার যোগ করো।',
            'explain' => '২ + ২ + ২ = ৬।',
        ]]]]]);
        $this->withoutVite();

        $this->actingAs($editor)
            ->get("/admin/lessons/{$lesson->id}/preview")
            ->assertOk()
            ->assertSee('name="_token"', false);

        $html = (string) $this->actingAs($editor)
            ->post("/admin/lessons/{$lesson->id}/preview", ['question' => 'b0-q0', 'answer' => '৬', 'tries' => 0])
            ->assertOk()
            ->getContent();

        $this->assertMatchesRegularExpression('/data-feedback="right"\s+class=/', $html);
        $this->assertMatchesRegularExpression('/data-feedback="hint"\s+hidden/', $html);
    }
}

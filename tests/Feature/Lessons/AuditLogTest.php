<?php

namespace Tests\Feature\Lessons;

use App\Models\AuditLog;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    public function test_an_edit_records_the_user_and_field_names_only(): void
    {
        $editor = User::factory()->editor()->create();
        $lesson = $this->saveLesson($editor);
        $this->actingAs($editor);

        $this->saveLesson($editor, $lesson, null, 'নতুন শিরোনাম');

        $log = AuditLog::where('auditable_type', (new Lesson)->getMorphClass())
            ->where('auditable_id', $lesson->id)
            ->where('action', 'updated')
            ->latest('id')
            ->firstOrFail();

        $this->assertSame($editor->id, $log->user_id);
        $this->assertContains('title', $log->changed);
        $this->assertStringNotContainsString('নতুন শিরোনাম', (string) json_encode($log->getAttributes(), JSON_UNESCAPED_UNICODE));
    }

    public function test_staff_password_changes_are_logged_without_the_password(): void
    {
        $user = User::factory()->editor()->create();
        $user->update(['password' => 'another-long-password']);

        $log = AuditLog::where('auditable_id', $user->id)->where('action', 'updated')->latest('id')->firstOrFail();

        $this->assertSame(['password'], $log->changed);
        $this->assertStringNotContainsString('another-long-password', (string) json_encode($log->getAttributes()));
    }

    public function test_only_admins_can_open_the_audit_log(): void
    {
        $this->actingAs(User::factory()->editor()->create())->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs(User::factory()->reviewer()->create())->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs(User::factory()->admin()->create())->get('/admin/audit-logs')->assertOk();
    }
}

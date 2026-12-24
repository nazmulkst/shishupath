<?php

namespace Tests\Feature\Staff;

use App\Enums\LessonStatus;
use App\Filament\Widgets\ContentStatsWidget;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PanelAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
    }

    public function test_a_user_without_a_role_is_forbidden(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    #[DataProvider('staffRoles')]
    public function test_staff_can_open_the_dashboard(string $role): void
    {
        $this->actingAs(User::factory()->{$role}()->create())->get('/admin')->assertOk();
    }

    public function test_the_dashboard_shows_content_counts(): void
    {
        Lesson::factory()->count(2)->create(['status' => LessonStatus::Draft]);
        Lesson::factory()->create(['status' => LessonStatus::InReview]);

        Lesson::factory()->published()->create();
        $this->actingAs(User::factory()->editor()->create());

        // Four chapters exist: one per lesson factory call.
        Livewire::test(ContentStatsWidget::class)
            ->assertSeeInOrder([
                __('admin.stats.chapters'), '4',
                __('admin.stats.draft'), '2',
                __('admin.stats.in_review'), '1',
                __('admin.stats.published'), '1',
            ]);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function staffRoles(): array
    {
        return ['editor' => ['editor'], 'reviewer' => ['reviewer'], 'admin' => ['admin']];
    }
}

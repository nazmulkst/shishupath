<?php

namespace Tests\Feature\Staff;

use App\Enums\UserRole;
use App\Filament\Resources\Staff\Pages\CreateStaff;
use App\Filament\Resources\Staff\Pages\EditStaff;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('nonAdminRoles')]
    public function test_non_admins_cannot_open_staff_pages(string $role): void
    {
        $user = User::factory()->{$role}()->create();
        $other = User::factory()->editor()->create();

        $this->actingAs($user)->get('/admin/staff')->assertForbidden();
        $this->actingAs($user)->get('/admin/staff/create')->assertForbidden();
        $this->actingAs($user)->get("/admin/staff/{$other->id}/edit")->assertForbidden();
    }

    public function test_an_admin_can_open_the_staff_list(): void
    {
        $this->actingAs(User::factory()->admin()->create())->get('/admin/staff')->assertOk();
    }

    public function test_an_admin_can_create_a_staff_member(): void
    {
        $this->actingAs(User::factory()->admin()->create());

        Livewire::test(CreateStaff::class)
            ->fillForm([
                'name' => 'নতুন এডিটর',
                'email' => 'editor@example.test',
                'role' => UserRole::Editor->value,
                'password' => 'a-long-password-123',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::where('email', 'editor@example.test')->sole();
        $this->assertSame(UserRole::Editor, $user->role);
        $this->assertNotSame('a-long-password-123', $user->getAuthPassword());
        $this->assertTrue(Hash::check('a-long-password-123', $user->getAuthPassword()));
    }

    public function test_an_admin_cannot_delete_themselves(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(EditStaff::class, ['record' => $admin->getRouteKey()])
            ->assertActionHidden(DeleteAction::class);

        $this->assertTrue($admin->cannot('delete', $admin));
    }

    public function test_an_admin_can_delete_another_staff_member(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $editor = User::factory()->editor()->create();

        Livewire::test(EditStaff::class, ['record' => $editor->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertModelMissing($editor);
    }

    public function test_the_last_admin_cannot_be_demoted(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Livewire::test(EditStaff::class, ['record' => $admin->getRouteKey()])
            ->fillForm(['role' => UserRole::Editor->value])
            ->call('save')
            ->assertHasFormErrors(['role']);

        $this->assertSame(UserRole::Admin, $admin->fresh()?->role);
    }

    public function test_an_admin_can_be_demoted_when_another_admin_exists(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $second = User::factory()->admin()->create();

        Livewire::test(EditStaff::class, ['record' => $second->getRouteKey()])
            ->fillForm(['role' => UserRole::Reviewer->value])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(UserRole::Reviewer, $second->fresh()?->role);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function nonAdminRoles(): array
    {
        return ['editor' => ['editor'], 'reviewer' => ['reviewer']];
    }
}

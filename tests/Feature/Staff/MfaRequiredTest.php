<?php

namespace Tests\Feature\Staff;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class MfaRequiredTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('publisherRoles')]
    public function test_publishers_without_an_app_code_must_set_one_up(string $role): void
    {
        $user = User::factory()->{$role}()->withoutMfa()->create();

        $this->actingAs($user)
            ->get('/admin')
            ->assertRedirect('/admin/multi-factor-authentication/set-up');
    }

    public function test_an_editor_is_not_forced_to_set_up_an_app_code(): void
    {
        $this->actingAs(User::factory()->editor()->withoutMfa()->create())
            ->get('/admin')
            ->assertOk();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function publisherRoles(): array
    {
        return ['reviewer' => ['reviewer'], 'admin' => ['admin']];
    }
}

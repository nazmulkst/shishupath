<?php

namespace Tests\Feature\Staff;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class CreateStaffCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_creates_a_staff_member_with_a_hashed_password(): void
    {
        $this->artisan('shishupath:create-staff')
            ->expectsQuestion(__('admin.command.name'), 'প্রথম অ্যাডমিন')
            ->expectsQuestion(__('admin.command.email'), 'admin@example.test')
            ->expectsQuestion(__('admin.command.role'), UserRole::Admin->value)
            ->expectsQuestion(__('admin.command.password'), 'a-long-password-123')
            ->assertSuccessful();

        $user = User::where('email', 'admin@example.test')->sole();
        $this->assertSame(UserRole::Admin, $user->role);
        $this->assertTrue(Hash::check('a-long-password-123', $user->getAuthPassword()));
    }
}

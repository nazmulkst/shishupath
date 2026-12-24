<?php

namespace Database\Factories;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function role(UserRole $role): static
    {
        return $this->state(fn (): array => ['role' => $role]);
    }

    public function admin(): static
    {
        return $this->role(UserRole::Admin)->withMfa();
    }

    public function reviewer(): static
    {
        return $this->role(UserRole::Reviewer)->withMfa();
    }

    public function editor(): static
    {
        return $this->role(UserRole::Editor);
    }

    /**
     * The user has set up an authenticator app (test secret only).
     */
    public function withMfa(): static
    {
        return $this->state(fn (): array => ['app_authentication_secret' => 'JBSWY3DPEHPK3PXP']);
    }

    public function withoutMfa(): static
    {
        return $this->state(fn (): array => ['app_authentication_secret' => null]);
    }
}

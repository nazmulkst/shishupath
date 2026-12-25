<?php

namespace Database\Factories;

use App\Enums\Avatar;
use App\Models\ChildProfile;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ChildProfile>
 */
class ChildProfileFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'class_id' => fn (): int => SchoolClass::query()->firstOrCreate(['level' => 4], ['name' => 'চতুর্থ শ্রেণি'])->id,
            'nickname' => fake()->randomElement(['তুলি', 'মিঠু', 'রবি', 'জুঁই']),
            'avatar' => fake()->randomElement(Avatar::cases()),
        ];
    }
}

<?php

namespace Database\Factories;

use App\Models\CurriculumYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CurriculumYear>
 */
class CurriculumYearFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'year' => fake()->unique()->numberBetween(2027, 2099),
            'is_current' => false,
        ];
    }
}

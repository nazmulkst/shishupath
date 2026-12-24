<?php

namespace Database\Factories;

use App\Enums\BlockType;
use App\Models\Lesson;
use App\Models\LessonBlock;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LessonBlock>
 */
class LessonBlockFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'lesson_id' => Lesson::factory(),
            'type' => BlockType::Explanation,
            'position' => fake()->numberBetween(1, 100),
            'content' => ['text' => fake()->paragraph()],
        ];
    }
}

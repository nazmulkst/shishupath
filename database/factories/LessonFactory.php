<?php

namespace Database\Factories;

use App\Enums\LessonStatus;
use App\Models\Chapter;
use App\Models\Lesson;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Lesson>
 */
class LessonFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'chapter_id' => Chapter::factory(),
            'slug' => fake()->unique()->slug(3),
            'title' => fake()->sentence(3),
            'position' => fake()->numberBetween(1, 100),
            'status' => LessonStatus::Draft,
            'published_at' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (): array => [
            'status' => LessonStatus::Published,
            'published_at' => now(),
        ]);
    }
}

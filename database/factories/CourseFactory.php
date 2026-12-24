<?php

namespace Database\Factories;

use App\Models\Course;
use App\Models\CurriculumYear;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Course>
 */
class CourseFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'curriculum_year_id' => CurriculumYear::factory(),
            'class_id' => SchoolClass::factory(),
            'subject_id' => Subject::factory(),
            'content_locale' => 'bn',
        ];
    }
}

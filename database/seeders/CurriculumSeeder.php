<?php

namespace Database\Seeders;

use App\Models\Course;
use App\Models\CurriculumYear;
use App\Models\SchoolClass;
use App\Models\Subject;
use Illuminate\Database\Seeder;

/**
 * Curriculum year 2027, Class 4, Math and English, and a course for each.
 * English lessons explain in Bangla, so its content locale is bn too; the
 * English words in them are marked in the page (App\Support\MathText).
 * Safe to run more than once.
 */
class CurriculumSeeder extends Seeder
{
    public function run(): void
    {
        $year = CurriculumYear::firstOrCreate(['year' => 2027], ['is_current' => true]);
        $class = SchoolClass::firstOrCreate(['level' => 4], ['name' => 'চতুর্থ শ্রেণি']);
        $math = Subject::firstOrCreate(['slug' => 'math'], ['name' => 'গণিত']);
        $english = Subject::firstOrCreate(['slug' => 'english'], ['name' => 'English']);

        Course::firstOrCreate(
            ['curriculum_year_id' => $year->id, 'class_id' => $class->id, 'subject_id' => $math->id],
            ['content_locale' => 'bn'],
        );

        Course::firstOrCreate(
            ['curriculum_year_id' => $year->id, 'class_id' => $class->id, 'subject_id' => $english->id],
            ['content_locale' => 'bn'],
        );
    }
}

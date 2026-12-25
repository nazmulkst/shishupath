<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\Course;
use Illuminate\Database\Seeder;

/**
 * The 11 chapter titles of the Class 4 Math book, in book order (titles
 * only; see docs/nctb-class4-books.md). Lessons are written separately.
 * Safe to run more than once; existing chapters are not changed.
 */
class Class4MathChaptersSeeder extends Seeder
{
    private const CHAPTERS = [
        1 => ['number-and-place-value', 'সংখ্যা ও স্থানীয় মান'],
        2 => ['addition-and-subtraction', 'যোগ ও বিয়োগ'],
        3 => ['multiplication', 'গুণ'],
        4 => ['division', 'ভাগ'],
        5 => ['number-sentences', 'গাণিতিক বাক্য'],
        6 => ['multiples-and-factors', 'গুণিতক ও গুণনীয়ক'],
        7 => ['fractions', 'সাধারণ ভগ্নাংশ'],
        8 => ['decimals', 'দশমিক ভগ্নাংশ'],
        9 => ['measurement', 'পরিমাপ'],
        10 => ['geometry', 'জ্যামিতি'],
        11 => ['data', 'উপাত্ত সংগ্রহ ও বিন্যস্তকরণ'],
    ];

    public function run(): void
    {
        $course = Course::query()
            ->whereRelation('curriculumYear', 'year', 2027)
            ->whereRelation('schoolClass', 'level', 4)
            ->whereRelation('subject', 'slug', 'math')
            ->firstOrFail();

        foreach (self::CHAPTERS as $position => [$slug, $title]) {
            Chapter::firstOrCreate(
                ['course_id' => $course->id, 'slug' => $slug],
                ['title' => $title, 'position' => $position],
            );
        }
    }
}

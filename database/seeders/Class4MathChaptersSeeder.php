<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\Course;
use Illuminate\Database\Seeder;

/**
 * The 11 chapter titles of the Class 4 Math book (2027 edition), in book
 * order, with the English title the book prints under each (titles only;
 * see docs/nctb-class4-books.md). Lessons are written separately.
 * Safe to run more than once; existing chapters are not changed.
 */
class Class4MathChaptersSeeder extends Seeder
{
    private const CHAPTERS = [
        1 => ['number-and-place-value', 'সংখ্যা ও স্থানীয় মান', 'Numbers and Place Value'],
        2 => ['addition-and-subtraction', 'যোগ ও বিয়োগ', 'Addition and Subtraction'],
        3 => ['multiplication', 'গুণ', 'Multiplication'],
        4 => ['division', 'ভাগ', 'Division'],
        5 => ['number-sentences', 'গাণিতিক বাক্য', 'Mathematical Sentence'],
        6 => ['multiples-and-factors', 'গুণিতক ও গুণনীয়ক', 'Multiples and Factors'],
        7 => ['fractions', 'সাধারণ ভগ্নাংশ', 'Common Fractions'],
        8 => ['decimals', 'দশমিক ভগ্নাংশ', 'Decimal Fractions'],
        9 => ['measurement', 'পরিমাপ', 'Measurement'],
        10 => ['geometry', 'জ্যামিতি', 'Geometry'],
        11 => ['data', 'উপাত্ত সংগ্রহ ও বিন্যস্তকরণ', 'Data Collection and Arrangement'],
    ];

    public function run(): void
    {
        $course = Course::query()
            ->whereRelation('curriculumYear', 'year', 2027)
            ->whereRelation('schoolClass', 'level', 4)
            ->whereRelation('subject', 'slug', 'math')
            ->firstOrFail();

        foreach (self::CHAPTERS as $position => [$slug, $title, $titleEn]) {
            $chapter = Chapter::firstOrCreate(
                ['course_id' => $course->id, 'slug' => $slug],
                ['title' => $title, 'title_en' => $titleEn, 'position' => $position],
            );

            // The sample chapter (Phase 2) was made before English titles existed.
            if ($chapter->title_en === null) {
                $chapter->update(['title_en' => $titleEn]);
            }
        }
    }
}

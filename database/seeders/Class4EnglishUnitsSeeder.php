<?php

namespace Database\Seeders;

use App\Models\Chapter;
use App\Models\Course;
use Illuminate\Database\Seeder;

/**
 * The 18 unit titles of English for Today, Class Four, in book order
 * (titles only; see docs/nctb-class4-books.md). Lessons are written
 * separately. Safe to run more than once; existing units are not changed.
 */
class Class4EnglishUnitsSeeder extends Seeder
{
    private const UNITS = [
        1 => ['introducing-one-another', 'Introducing One Another'],
        2 => ['have-a-great-day', 'Have a Great Day'],
        3 => ['my-school-assembly', 'My School Assembly'],
        4 => ['enjoying-annual-sports', 'Enjoying Annual Sports'],
        5 => ['the-little-doctor', 'The Little Doctor'],
        6 => ['sounds-and-numbers', 'Sounds and Numbers'],
        7 => ['telling-the-time', 'Telling the Time'],
        8 => ['my-family', 'My Family'],
        9 => ['gardening', 'Gardening'],
        10 => ['a-letter-to-a-friend', 'A Letter to a Friend'],
        11 => ['a-holiday-trip', 'A Holiday Trip'],
        12 => ['making-friends', 'Making Friends'],
        13 => ['visiting-the-book-fair', 'Planning to Visit the Book Fair'],
        14 => ['tears-of-the-earth', 'Poem: Tears of the Earth'],
        15 => ['environment-pollution', 'Environment Pollution'],
        16 => ['talking-with-a-nepalese-boy', 'Talking with a Nepalese Boy'],
        17 => ['the-land-of-mountains', 'The Land of Mountains'],
        18 => ['caring-for-others', 'Caring for Others'],
    ];

    public function run(): void
    {
        $course = Course::query()
            ->whereRelation('curriculumYear', 'year', 2027)
            ->whereRelation('schoolClass', 'level', 4)
            ->whereRelation('subject', 'slug', 'english')
            ->firstOrFail();

        foreach (self::UNITS as $position => [$slug, $title]) {
            Chapter::firstOrCreate(
                ['course_id' => $course->id, 'slug' => $slug],
                ['title' => $title, 'position' => $position],
            );
        }
    }
}

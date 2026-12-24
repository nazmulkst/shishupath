<?php

namespace Tests\Feature\Content;

use App\Models\Chapter;
use App\Models\Course;
use App\Models\CurriculumYear;
use App\Models\Lesson;
use App\Models\LessonBlock;
use App\Models\SchoolClass;
use App\Models\Subject;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederIdempotentTest extends TestCase
{
    use RefreshDatabase;

    public function test_running_the_seeders_twice_adds_nothing(): void
    {
        $this->seed(DatabaseSeeder::class);
        $first = $this->counts();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($first, $this->counts());
    }

    /**
     * @return array<string, int>
     */
    private function counts(): array
    {
        return [
            'years' => CurriculumYear::count(),
            'classes' => SchoolClass::count(),
            'subjects' => Subject::count(),
            'courses' => Course::count(),
            'chapters' => Chapter::count(),
            'lessons' => Lesson::count(),
            'blocks' => LessonBlock::count(),
        ];
    }
}

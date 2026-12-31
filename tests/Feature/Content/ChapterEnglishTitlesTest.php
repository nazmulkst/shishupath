<?php

namespace Tests\Feature\Content;

use App\Models\Chapter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The 2027 Class 4 Math book prints an English title under each Bangla
 * chapter title. The site shows it too, marked as English.
 */
class ChapterEnglishTitlesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();
    }

    public function test_every_math_chapter_has_its_english_title(): void
    {
        $titles = $this->mathChapters()->pluck('title_en', 'slug')->all();

        $this->assertCount(11, $titles);
        $this->assertSame('Numbers and Place Value', $titles['number-and-place-value']);
        $this->assertSame('Mathematical Sentence', $titles['number-sentences']);
        $this->assertSame('Data Collection and Arrangement', $titles['data']);
        $this->assertNotContains(null, $titles);
    }

    public function test_the_chapter_and_course_pages_show_it_as_english(): void
    {
        $this->get('/class-4/math/multiplication')
            ->assertOk()
            ->assertSee('<p lang="en" class="mt-1 text-lg font-semibold text-emerald-700">Multiplication</p>', false);

        $this->get('/class-4/math')
            ->assertOk()
            ->assertSee('<span lang="en" class="block text-base text-emerald-700">Multiplication</span>', false);
    }

    public function test_a_chapter_without_an_english_title_shows_none(): void
    {
        $this->mathChapters()->where('slug', 'multiplication')->update(['title_en' => null]);

        $this->get('/class-4/math/multiplication')->assertOk()->assertDontSee('<p lang="en" class="mt-1', false);
    }

    public function test_the_migration_fills_chapters_already_on_the_site(): void
    {
        /** @var Migration $migration */
        $migration = require database_path('migrations/2027_01_01_100000_add_title_en_to_chapters.php');

        $migration->down();
        $migration->up();

        $this->assertSame('Common Fractions', $this->mathChapters()->where('slug', 'fractions')->value('title_en'));
        $this->assertSame(0, $this->mathChapters()->whereNull('title_en')->count());
    }

    /**
     * @return Builder<Chapter>
     */
    private function mathChapters()
    {
        return Chapter::query()->whereHas('course', fn ($course) => $course
            ->whereRelation('curriculumYear', 'year', 2027)
            ->whereRelation('schoolClass', 'level', 4)
            ->whereRelation('subject', 'slug', 'math'));
    }
}

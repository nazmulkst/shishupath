<?php

namespace Tests\Feature\Content;

use App\Models\Chapter;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Unit titles follow the 2027 English for Today: Unit 13 is "Planning to
 * Visit a Book Fair".
 */
class EnglishUnitTitlesTest extends TestCase
{
    use RefreshDatabase;

    private const OLD = 'Planning to Visit the Book Fair';

    private const NEW = 'Planning to Visit a Book Fair';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_unit_13_has_its_2027_title(): void
    {
        $this->assertSame(self::NEW, $this->unit13()->title);
    }

    public function test_the_migration_renames_the_old_title_on_the_site(): void
    {
        $this->unit13()->update(['title' => self::OLD]);

        $this->migration()->up();

        $this->assertSame(self::NEW, $this->unit13()->title);
    }

    public function test_the_migration_keeps_a_title_an_admin_chose(): void
    {
        $this->unit13()->update(['title' => 'Our Book Fair Day']);

        $this->migration()->up();

        $this->assertSame('Our Book Fair Day', $this->unit13()->title);
    }

    private function unit13(): Chapter
    {
        return Chapter::where('slug', 'visiting-the-book-fair')->sole();
    }

    private function migration(): Migration
    {
        return require database_path('migrations/2027_01_02_100000_rename_english_unit_13.php');
    }
}

<?php

namespace Tests\Feature\Ops;

use App\Models\LessonVersion;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ContentReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_reports_the_seeded_content(): void
    {
        $this->seed(DatabaseSeeder::class);

        $output = $this->report();

        $this->assertMatchesRegularExpression('/অধ্যায়\s*\|\s*29\s/u', $output);
        $this->assertMatchesRegularExpression('/প্রকাশিত পাঠ\s*\|\s*2\s/u', $output);
        $this->assertMatchesRegularExpression('/প্রকাশিত কুইজ\s*\|\s*1\s/u', $output);
        $this->assertMatchesRegularExpression('/প্রকাশিত সংস্করণ\s*\|\s*3\s/u', $output);
        $this->assertMatchesRegularExpression('/অডিও ফাইল\s*\|\s*5\s/u', $output);
        $this->assertMatchesRegularExpression('/অডিওর মোট বাইট\s*\|\s*[1-9][0-9]*\s/u', $output);

        $migrations = glob(database_path('migrations/*.php')) ?: [];
        $this->assertStringContainsString(basename((string) end($migrations), '.php'), $output);
    }

    public function test_it_never_prints_names_or_emails(): void
    {
        $this->seed(DatabaseSeeder::class);
        $staff = User::factory()->admin()->create(['name' => 'Rahima Test', 'email' => 'rahima@example.test']);

        $output = $this->report();

        $this->assertMatchesRegularExpression('/কর্মী অ্যাকাউন্ট\s*\|\s*1\s/u', $output);
        $this->assertStringNotContainsString($staff->name, $output);
        $this->assertStringNotContainsString($staff->email, $output);
        $this->assertStringNotContainsString('@', $output);
    }

    public function test_the_fingerprint_changes_when_published_content_changes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $before = $this->report();

        LessonVersion::query()->firstOrFail()->update(['title' => 'বদলানো শিরোনাম']);

        $this->assertNotSame($before, $this->report());
    }

    public function test_the_fingerprint_changes_when_an_audio_file_changes(): void
    {
        $this->seed(DatabaseSeeder::class);
        $before = $this->report();

        DB::update("update media_contents set content = content || '\\x00'::bytea where media_id = (select min(media_id) from media_contents)");

        $this->assertNotSame($before, $this->report());
    }

    public function test_it_can_report_on_another_connection(): void
    {
        $this->seed(DatabaseSeeder::class);

        // The test database stands in for a restored copy. The seeded rows sit
        // in this test's open transaction, so a second connection sees the
        // tables but not the rows: that proves the report used it.
        config(['database.connections.restore.database' => config('database.connections.pgsql.database')]);

        $this->assertMatchesRegularExpression('/অধ্যায়\s*\|\s*29\s/u', $this->report());

        $this->assertSame(0, Artisan::call('shishupath:content-report', ['--database' => 'restore']));
        $this->assertMatchesRegularExpression('/অধ্যায়\s*\|\s*0\s/u', Artisan::output());
    }

    private function report(): string
    {
        $this->assertSame(0, Artisan::call('shishupath:content-report'));

        return Artisan::output();
    }
}

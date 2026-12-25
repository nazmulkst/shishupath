<?php

namespace Tests\Feature\Public;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * CLAUDE.md: a lesson's first load stays under 150 KB without audio.
 * Counts the HTML plus the built CSS and the three scripts (uncompressed, the worst case).
 */
class PageWeightTest extends TestCase
{
    use RefreshDatabase;

    private const LIMIT_BYTES = 150 * 1024;

    public function test_lesson_first_load_is_under_150_kb(): void
    {
        $manifest = public_path('build/manifest.json');

        if (! is_file($manifest)) {
            $this->markTestSkipped('Run npm run build first (CI always does).');
        }

        $this->seed(DatabaseSeeder::class);

        /** @var array<string, array{file: string}> $entries */
        $entries = json_decode((string) file_get_contents($manifest), true);
        $css = (int) filesize(public_path('build/'.$entries['resources/css/app.css']['file']))
            + (int) filesize(public_path('build/'.$entries['resources/js/practice.js']['file']))
            + (int) filesize(public_path('build/'.$entries['resources/js/progress.js']['file']))
            + (int) filesize(public_path('build/'.$entries['resources/js/offline.js']['file']));

        foreach (['equal-groups', '24-times-3', 'quiz'] as $slug) {
            $html = strlen((string) $this->get("/class-4/math/multiplication/{$slug}")->assertOk()->getContent());

            $this->assertLessThan(self::LIMIT_BYTES, $html + $css, "{$slug}: HTML {$html} B + CSS and JS {$css} B");
        }
    }
}

<?php

namespace Tests\Feature\Staff;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Tests\TestCase;

class NoOutsideAssetsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Check the built asset links, even while a local Vite dev server runs.
        Vite::useHotFile(storage_path('framework/testing/no-vite-hot-file'));
    }

    public function test_the_admin_login_page_loads_nothing_from_other_websites(): void
    {
        $this->assertOnlyOwnUrls($this->get('/admin/login')->assertOk()->getContent());
    }

    public function test_the_dashboard_loads_nothing_from_other_websites(): void
    {
        $html = $this->actingAs(User::factory()->admin()->create())->get('/admin')->assertOk()->getContent();

        $this->assertOnlyOwnUrls($html);
    }

    public function test_public_pages_load_nothing_from_other_websites(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['/', '/class-4/math', '/class-4/math/multiplication', '/class-4/math/multiplication/equal-groups'] as $url) {
            $this->assertOnlyOwnUrls($this->get($url)->assertOk()->getContent());
        }
    }

    private function assertOnlyOwnUrls(string|false $html): void
    {
        $this->assertIsString($html);

        preg_match_all('~(?:src|href)\s*=\s*["\'](https?://[^"\']+)~i', $html, $matches);
        $own = rtrim((string) config('app.url'), '/');

        $outside = array_values(array_filter(
            $matches[1],
            fn (string $url): bool => ! str_starts_with($url, $own),
        ));

        $this->assertSame([], $outside, 'Outside URLs found: '.implode(', ', $outside));
    }
}

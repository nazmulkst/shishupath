<?php

namespace Tests\Feature\Ops;

use App\Http\Middleware\StrictContentSecurityPolicy;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    private const PUBLIC_PAGES = [
        '/',
        '/class-4/math',
        '/class-4/math/multiplication',
        '/class-4/math/multiplication/equal-groups',
    ];

    protected function setUp(): void
    {
        parent::setUp();

        // Behave like the built site, even while a local Vite dev server runs.
        Vite::useHotFile(storage_path('framework/testing/no-vite-hot-file'));
    }

    public function test_public_pages_block_every_script(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (self::PUBLIC_PAGES as $url) {
            $response = $this->get($url)->assertOk();

            $response->assertHeader('Content-Security-Policy', StrictContentSecurityPolicy::POLICY);
            $this->assertStringContainsString("script-src 'none'", $response->headers->get('Content-Security-Policy'));
            $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
            $this->assertBasicHeaders($response);
        }
    }

    public function test_public_pages_have_no_inline_scripts_the_policy_would_break(): void
    {
        $this->seed(DatabaseSeeder::class);

        // An admin page rendered earlier in this PHP process leaves Livewire
        // ready to inject its scripts; a real request always starts clean.
        app('livewire')->flushState();

        foreach (self::PUBLIC_PAGES as $url) {
            $this->assertStringNotContainsString('<script', $this->get($url)->getContent());
        }
    }

    public function test_the_admin_login_page_has_the_basic_headers_but_not_the_strict_policy(): void
    {
        $response = $this->get('/admin/login')->assertOk();

        $this->assertBasicHeaders($response);
        $response->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_the_health_check_has_the_basic_headers(): void
    {
        $this->assertBasicHeaders($this->get('/up')->assertOk());
    }

    public function test_the_strict_policy_is_skipped_only_while_the_vite_dev_server_runs(): void
    {
        $hot = storage_path('framework/testing/vite-hot-file-for-test');
        file_put_contents($hot, 'http://localhost:5173');

        try {
            Vite::useHotFile($hot);

            $this->get('/')->assertOk()->assertHeaderMissing('Content-Security-Policy');
        } finally {
            unlink($hot);
        }
    }

    private function assertBasicHeaders(TestResponse $response): void
    {
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertStringContainsString('camera=()', $response->headers->get('Permissions-Policy'));
    }
}

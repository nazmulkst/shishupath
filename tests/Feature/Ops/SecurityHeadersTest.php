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

    public function test_public_pages_run_only_our_own_scripts(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (self::PUBLIC_PAGES as $url) {
            $response = $this->get($url)->assertOk();

            $response->assertHeader('Content-Security-Policy', StrictContentSecurityPolicy::POLICY);
            $csp = (string) $response->headers->get('Content-Security-Policy');
            $this->assertStringContainsString("script-src 'self';", $csp);
            $this->assertStringNotContainsString("'unsafe-inline'", explode(';', explode('script-src', $csp)[1])[0]);
            $this->assertStringNotContainsString("'unsafe-eval'", $csp);
            $this->assertStringContainsString("frame-ancestors 'none'", $response->headers->get('Content-Security-Policy'));
            $this->assertBasicHeaders($response);
        }
    }

    public function test_public_pages_have_no_inline_scripts_the_policy_would_break(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (self::PUBLIC_PAGES as $url) {
            $html = (string) $this->get($url)->getContent();
            preg_match_all('/<script\b[^>]*>/i', $html, $tags);

            foreach ($tags[0] as $tag) {
                // Only our own built modules, never inline code.
                $this->assertMatchesRegularExpression('#^<script type="module" src="'.preg_quote(url('/build/assets'), '#').'/(practice|progress|offline)-[A-Za-z0-9_-]+\.js"( data-navigate-track="reload")?>$#', $tag, $url);
            }

            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\bsrc=)[^>]*>/i', $html, $url);
        }
    }

    public function test_pages_load_only_the_scripts_they_need(): void
    {
        $this->seed(DatabaseSeeder::class);

        foreach (['/class-4/math', '/privacy'] as $url) {
            $this->assertStringNotContainsString('<script', (string) $this->get($url)->getContent(), $url);
        }

        // The home page lists chapters saved on the phone.
        $home = (string) $this->get('/')->getContent();
        $this->assertSame(1, substr_count($home, '<script'));
        $this->assertStringContainsString('/offline-', $home);

        // Ticks and stars, and keeping the chapter on the phone.
        $chapter = (string) $this->get('/class-4/math/multiplication')->getContent();
        $this->assertSame(2, substr_count($chapter, '<script'));
        $this->assertStringContainsString('/progress-', $chapter);
        $this->assertStringContainsString('/offline-', $chapter);
    }

    public function test_the_admin_login_page_has_the_basic_headers_but_not_the_strict_policy(): void
    {
        $response = $this->get('/admin/login')->assertOk();

        $this->assertBasicHeaders($response);
        $response->assertHeaderMissing('Content-Security-Policy');
    }

    public function test_https_responses_ask_browsers_to_stay_on_https(): void
    {
        $this->get('https://localhost/up')->assertOk()->assertHeader('Strict-Transport-Security', 'max-age=31536000');
        $this->get('http://localhost/up')->assertOk()->assertHeaderMissing('Strict-Transport-Security');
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

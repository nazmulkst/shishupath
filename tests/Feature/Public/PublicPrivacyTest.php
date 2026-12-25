<?php

namespace Tests\Feature\Public;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PublicPrivacyTest extends TestCase
{
    use RefreshDatabase;

    #[DataProvider('publicPages')]
    public function test_public_pages_set_no_cookies_and_are_cacheable(string $url): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->withoutVite();

        $response = $this->get($url)->assertOk();

        $this->assertSame([], $response->headers->getCookies(), "Cookies set on {$url}");
        $this->assertFalse($response->headers->has('Set-Cookie'));
        $this->assertStringContainsString('public', (string) $response->headers->get('Cache-Control'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function publicPages(): array
    {
        return [
            'home' => ['/'],
            'privacy' => ['/privacy'],
            'course' => ['/class-4/math'],
            'chapter' => ['/class-4/math/multiplication'],
            'quiz' => ['/class-4/math/multiplication/quiz'],
            'lesson' => ['/class-4/math/multiplication/24-times-3'],
            'offline page' => ['/offline'],
            'web app manifest' => ['/manifest.webmanifest'],
            'chapter to keep' => ['/offline/class-4/math/multiplication'],
        ];
    }
}

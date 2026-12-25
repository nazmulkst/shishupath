<?php

namespace Tests\Feature\Public;

use App\Actions\Media\StoreAudio;
use App\Http\Middleware\StrictContentSecurityPolicy;
use App\Models\Media;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Vite;
use Illuminate\Testing\TestResponse;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Tests\TestCase;

class AudioServingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Vite::useHotFile(storage_path('framework/testing/no-vite-hot-file'));
    }

    public function test_a_live_clip_plays_with_long_caching_and_no_cookies(): void
    {
        $clip = $this->clip('times');
        $response = $this->get('/audio/'.$clip->sha256.'.mp3');

        $response->assertOk()
            ->assertHeader('Content-Type', 'audio/mpeg')
            ->assertHeader('Accept-Ranges', 'bytes')
            ->assertHeader('ETag', '"'.$clip->sha256.'"')
            ->assertHeader('Content-Security-Policy', StrictContentSecurityPolicy::POLICY)
            ->assertHeaderMissing('Set-Cookie');
        $this->assertStringContainsString('immutable', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('max-age=31536000', (string) $response->headers->get('Cache-Control'));
        $this->assertSame($this->seededBytes('times'), $this->body($response));
    }

    public function test_a_range_request_gets_part_of_the_file(): void
    {
        $response = $this->get('/audio/'.$this->clip('times')->sha256.'.mp3', ['Range' => 'bytes=0-99']);

        $response->assertStatus(206);
        $this->assertSame(substr($this->seededBytes('times'), 0, 100), $this->body($response));
        $this->assertStringStartsWith('bytes 0-99/', (string) $response->headers->get('Content-Range'));
    }

    public function test_a_clip_that_no_published_lesson_uses_is_not_public(): void
    {
        // A valid clip no lesson uses: a seeded file plus an ID3v1 tag.
        $unused = app(StoreAudio::class)->asSystem($this->seededBytes('times').'TAG'.str_repeat("\0", 125));

        $this->get('/audio/'.$unused->sha256.'.mp3')->assertNotFound();
        $this->get('/audio/'.str_repeat('b', 64).'.mp3')->assertNotFound();
        $this->get('/audio/not-a-hash.mp3')->assertNotFound();
    }

    public function test_the_disk_copy_is_rebuilt_from_the_database(): void
    {
        $clip = $this->clip('times');
        $copy = storage_path('app/audio-cache/'.$clip->sha256.'.mp3');

        $this->get('/audio/'.$clip->sha256.'.mp3')->assertOk();
        $this->assertFileExists($copy);

        unlink($copy);

        $response = $this->get('/audio/'.$clip->sha256.'.mp3')->assertOk();
        $this->assertSame($this->seededBytes('times'), $this->body($response));
    }

    private function clip(string $name): Media
    {
        return Media::query()->where('sha256', hash('sha256', $this->seededBytes($name)))->firstOrFail();
    }

    private function seededBytes(string $name): string
    {
        return (string) file_get_contents(database_path("seeders/audio/{$name}.mp3"));
    }

    private function body(TestResponse $response): string
    {
        $this->assertInstanceOf(BinaryFileResponse::class, $response->baseResponse);

        ob_start();
        $response->baseResponse->sendContent();

        return (string) ob_get_clean();
    }
}

<?php

namespace Tests\Feature\Media;

use App\Actions\Media\StoreAudio;
use App\Models\Media;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class StoreAudioTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_store_a_small_mp3(): void
    {
        $bytes = $this->clip();

        $media = app(StoreAudio::class)->handle(User::factory()->editor()->create(), $bytes);

        $this->assertSame('audio/mpeg', $media->mime_type);
        $this->assertSame(strlen($bytes), $media->size_bytes);
        $this->assertSame(1254, $media->duration_ms);
        $this->assertSame(hash('sha256', $bytes), $media->sha256);
        $this->assertSame($bytes, $media->bytes());
    }

    public function test_the_same_file_twice_is_stored_once(): void
    {
        $editor = User::factory()->editor()->create();

        $first = app(StoreAudio::class)->handle($editor, $this->clip());
        $second = app(StoreAudio::class)->handle($editor, $this->clip());

        $this->assertTrue($first->is($second));
        $this->assertSame(1, Media::query()->count());
    }

    /**
     * @return array<string, array{string}>
     */
    public static function badFiles(): array
    {
        return [
            'too big' => ['too-big'],
            'bitrate too high' => ['high-bitrate.mp3'],
            'too long' => ['too-long.mp3'],
            'wav' => ['tone.wav'],
            'text' => ['text'],
            'empty' => ['empty'],
        ];
    }

    #[DataProvider('badFiles')]
    public function test_it_refuses_files_that_would_be_slow_or_are_not_mp3(string $file): void
    {
        $bytes = match ($file) {
            'too-big' => $this->clip().str_repeat("\0", 150 * 1024),
            'text' => 'not audio at all',
            'empty' => '',
            default => (string) file_get_contents(base_path('tests/fixtures/audio/'.$file)),
        };

        try {
            app(StoreAudio::class)->handle(User::factory()->editor()->create(), $bytes);
            $this->fail('The file should be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('audio', $e->errors());
        }

        $this->assertSame(0, Media::query()->count());
    }

    public function test_someone_who_is_not_staff_cannot_upload(): void
    {
        $user = User::factory()->create();

        $this->assertFalse($user->can('create', Media::class));
        $this->assertTrue(User::factory()->editor()->create()->can('create', Media::class));

        $this->expectException(AuthorizationException::class);

        app(StoreAudio::class)->handle($user, $this->clip());
    }

    private function clip(): string
    {
        return (string) file_get_contents(database_path('seeders/audio/times.mp3'));
    }
}

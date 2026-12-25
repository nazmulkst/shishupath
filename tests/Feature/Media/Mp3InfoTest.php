<?php

namespace Tests\Feature\Media;

use App\Support\Mp3Info;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class Mp3InfoTest extends TestCase
{
    /**
     * @return array<string, array{string, int}>
     */
    public static function clips(): array
    {
        // Durations as reported by ffprobe for the same files.
        return [
            'times' => ['times', 1254],
            'equal groups' => ['equal-groups', 1593],
            'sentence' => ['three-groups-of-four', 2873],
        ];
    }

    #[DataProvider('clips')]
    public function test_it_reads_the_seeded_clips(string $name, int $durationMs): void
    {
        $info = Mp3Info::fromBytes((string) file_get_contents(database_path("seeders/audio/{$name}.mp3")));

        $this->assertNotNull($info);
        $this->assertSame(32, $info->bitrateKbps);
        $this->assertSame(22050, $info->sampleRate);
        $this->assertSame(1, $info->channels);
        $this->assertSame($durationMs, $info->durationMs);
    }

    public function test_it_reads_bitrate_and_duration_of_other_files(): void
    {
        $high = Mp3Info::fromBytes((string) file_get_contents(base_path('tests/fixtures/audio/high-bitrate.mp3')));
        $long = Mp3Info::fromBytes((string) file_get_contents(base_path('tests/fixtures/audio/too-long.mp3')));

        $this->assertGreaterThanOrEqual(128, $high?->bitrateKbps);
        $this->assertSame(35_208, $long?->durationMs);
    }

    public function test_it_rejects_files_that_are_not_mp3(): void
    {
        $this->assertNull(Mp3Info::fromBytes((string) file_get_contents(base_path('tests/fixtures/audio/tone.wav'))));
        $this->assertNull(Mp3Info::fromBytes('This is a text file renamed to .mp3'));
        $this->assertNull(Mp3Info::fromBytes(''));
        $this->assertNull(Mp3Info::fromBytes("\xFF\xFB"));
    }
}

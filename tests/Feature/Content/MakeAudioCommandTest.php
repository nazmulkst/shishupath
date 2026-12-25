<?php

namespace Tests\Feature\Content;

use App\Support\LessonClips;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;
use Tests\TestCase;

class MakeAudioCommandTest extends TestCase
{
    private string $folder;

    private string $unit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->folder = sys_get_temp_dir().'/shishupath-audio-'.bin2hex(random_bytes(6));
        $this->unit = $this->folder.'/class-4/english/my-family';
        File::ensureDirectoryExists($this->folder);
        File::put($this->folder.'/voice.onnx', 'a voice');
        config(['services.piper' => ['command' => 'piper', 'voice' => $this->folder.'/voice.onnx', 'length_scale' => 1.15, 'lame' => 'lame']]);
        Http::preventStrayRequests();
        Process::preventStrayProcesses();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->folder);
        parent::tearDown();
    }

    public function test_it_makes_each_missing_clip_on_this_computer_from_the_english_line_only(): void
    {
        $this->write(['This is my mother.', 'I love my family.']);
        $this->fakeVoice();

        $this->assertSame(0, Artisan::call('shishupath:make-audio', ['--path' => $this->folder]));

        $this->assertSame($this->clip(), file_get_contents(LessonClips::path($this->unit, 'This is my mother.')));
        $this->assertFileExists(LessonClips::path($this->unit, 'I love my family.'));
        Process::assertRanTimes(fn (PendingProcess $process): bool => $process->command[0] === 'piper', 2);
        Process::assertRan(fn (PendingProcess $process): bool => $process->command[0] === 'piper'
            && $process->input === 'This is my mother.'
            && in_array($this->folder.'/voice.onnx', $process->command, true));
        Process::assertRan(fn (PendingProcess $process): bool => $process->command[0] === 'lame'
            && in_array('32', $process->command, true));
        Http::assertNothingSent();
    }

    public function test_a_line_without_an_ending_mark_is_spoken_as_a_sentence(): void
    {
        $this->write(['friend', 'Hello!', 'Dear Priya,']);
        $this->fakeVoice();

        Artisan::call('shishupath:make-audio', ['--path' => $this->folder]);

        Process::assertRan(fn (PendingProcess $process): bool => $process->input === 'friend.');
        Process::assertRan(fn (PendingProcess $process): bool => $process->input === 'Hello!');
        Process::assertRan(fn (PendingProcess $process): bool => $process->input === 'Dear Priya.');
        $this->assertFileExists(LessonClips::path($this->unit, 'friend'));
    }

    public function test_a_clip_that_exists_is_kept_and_not_asked_for_again(): void
    {
        $this->write(['This is my mother.']);
        $this->fakeVoice();
        Artisan::call('shishupath:make-audio', ['--path' => $this->folder]);

        Artisan::call('shishupath:make-audio', ['--path' => $this->folder]);

        Process::assertRanTimes(fn (PendingProcess $process): bool => $process->command[0] === 'piper', 1);
    }

    public function test_changed_words_need_a_new_clip(): void
    {
        $this->assertSame(LessonClips::name(' This  is my mother. '), LessonClips::name('This is my mother.'));
        $this->assertNotSame(LessonClips::name('This is my mother.'), LessonClips::name('This is my father.'));
    }

    public function test_a_dry_run_makes_nothing_and_needs_no_voice(): void
    {
        config(['services.piper.voice' => null]);
        $this->write(['This is my mother.']);

        $this->assertSame(0, Artisan::call('shishupath:make-audio', ['--path' => $this->folder, '--dry-run' => true]));

        $this->assertStringContainsString(__('ops.audio.would_make'), Artisan::output());
        $this->assertDirectoryDoesNotExist($this->unit.'/audio');
        Process::assertNothingRan();
    }

    public function test_without_the_voice_file_it_stops_before_making_anything(): void
    {
        config(['services.piper.voice' => $this->folder.'/missing.onnx']);
        $this->write(['This is my mother.']);

        $this->assertSame(1, Artisan::call('shishupath:make-audio', ['--path' => $this->folder]));

        $this->assertStringContainsString(__('ops.audio.no_voice'), Artisan::output());
        Process::assertNothingRan();
    }

    public function test_a_clip_too_slow_for_a_phone_is_not_saved(): void
    {
        $this->write(['This is my mother.']);
        $this->fakeVoice((string) file_get_contents(base_path('tests/fixtures/audio/high-bitrate.mp3')));

        $this->assertSame(1, Artisan::call('shishupath:make-audio', ['--path' => $this->folder]));

        $this->assertFileDoesNotExist(LessonClips::path($this->unit, 'This is my mother.'));
    }

    public function test_a_voice_that_fails_saves_nothing_and_leaves_no_temporary_files(): void
    {
        $this->write(['This is my mother.']);
        $before = glob(sys_get_temp_dir().'/clip*') ?: [];
        Process::fake(['*' => Process::result(errorOutput: 'model failed', exitCode: 1)]);

        $this->assertSame(1, Artisan::call('shishupath:make-audio', ['--path' => $this->folder]));

        $this->assertStringContainsString('model failed', Artisan::output());
        $this->assertFileDoesNotExist(LessonClips::path($this->unit, 'This is my mother.'));
        $this->assertSame($before, glob(sys_get_temp_dir().'/clip*') ?: []);
    }

    public function test_unused_clips_are_only_deleted_with_prune(): void
    {
        $this->write(['This is my mother.']);
        $this->fakeVoice();
        Artisan::call('shishupath:make-audio', ['--path' => $this->folder]);
        $old = LessonClips::path($this->unit, 'This is my mother.');
        $this->write(['This is my father.']);

        Artisan::call('shishupath:make-audio', ['--path' => $this->folder]);
        $this->assertFileExists($old);

        Artisan::call('shishupath:make-audio', ['--path' => $this->folder, '--prune' => true]);
        $this->assertFileDoesNotExist($old);
        $this->assertFileExists(LessonClips::path($this->unit, 'This is my father.'));
    }

    /**
     * @param  list<string>  $lines
     */
    private function write(array $lines): void
    {
        File::ensureDirectoryExists($this->unit);
        File::put($this->unit.'/01-family-words.json', (string) json_encode(['title' => 'Family Words', 'blocks' => [
            ['type' => 'story', 'content' => ['text' => 'This is my family.']],
            ['type' => 'audio', 'content' => ['lines' => array_map(fn (string $en): array => ['en' => $en, 'bn' => 'মা'], $lines)]],
        ]]));
    }

    /**
     * Piper writes a WAV file and lame writes the MP3, as the real ones do.
     */
    private function fakeVoice(?string $bytes = null): void
    {
        Process::fake(function (PendingProcess $process) use ($bytes) {
            $command = $process->command;
            assert(is_array($command));

            if ($command[0] === 'piper') {
                file_put_contents($command[array_search('--output_file', $command, true) + 1], 'RIFF');
            } else {
                file_put_contents((string) end($command), $bytes ?? $this->clip());
            }

            return Process::result();
        });
    }

    private function clip(): string
    {
        return (string) file_get_contents(database_path('seeders/audio/times.mp3'));
    }
}

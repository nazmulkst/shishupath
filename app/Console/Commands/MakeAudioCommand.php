<?php

namespace App\Console\Commands;

use App\Support\AudioCheck;
use App\Support\LessonClips;
use App\Support\LessonFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Process;
use InvalidArgumentException;

/**
 * Makes the missing English clips for the lesson files' audio lines, once,
 * on a staff computer, with Piper: a free voice program that runs on that
 * computer, so nothing is sent anywhere. Its voice turns the line into a
 * WAV file and lame makes a small MP3 of it. The clips are saved next to
 * the lessons and committed; the import command brings them in, and a
 * reviewer listens to each one before publishing. The live site never
 * runs this. See docs/ops/english-audio.md.
 */
class MakeAudioCommand extends Command
{
    protected $signature = 'shishupath:make-audio
        {--dry-run : Show which clips are missing without making them}
        {--prune : Delete clips whose line is gone}
        {--path= : Folder that holds class-N/subject/chapter/*.json (default: database/content)}';

    protected $description = 'Make missing English clips for lesson files (Piper voice, staff computer only)';

    public function handle(): int
    {
        $root = rtrim((string) ($this->option('path') ?: database_path('content')), '/');
        $dryRun = (bool) $this->option('dry-run');
        $voice = (string) config('services.piper.voice');

        try {
            $wanted = $this->wantedClips($root);
        } catch (InvalidArgumentException $e) {
            $this->error(__('ops.import.bad_file', ['error' => $e->getMessage()]));

            return self::FAILURE;
        }

        $missing = array_filter($wanted, fn (string $en, string $path): bool => ! is_file($path), ARRAY_FILTER_USE_BOTH);

        if ($missing !== [] && ! $dryRun && ! is_file($voice)) {
            $this->error(__('ops.audio.no_voice'));

            return self::FAILURE;
        }

        $rows = [];
        $made = 0;
        $failed = false;

        foreach ($missing as $path => $en) {
            $file = basename(dirname($path, 2)).'/'.basename($path);

            if ($dryRun) {
                $rows[] = [$en, $file, __('ops.audio.would_make')];

                continue;
            }

            $problem = $this->make($voice, $en, $path);
            $failed = $failed || $problem !== null;
            $made += $problem === null ? 1 : 0;
            $rows[] = [$en, $file, $problem ?? __('ops.audio.made')];
        }

        if ($rows !== []) {
            $this->table([__('ops.audio.line'), __('ops.audio.file'), __('ops.audio.outcome')], $rows);
        }

        $this->cleanUp($root, $wanted, $dryRun);

        $this->info($dryRun ? __('ops.audio.dry_run') : __('ops.audio.done', [
            'made' => $made,
            'kept' => count($wanted) - count($missing),
        ]));

        return $failed ? self::FAILURE : self::SUCCESS;
    }

    /**
     * Every clip the lesson files need, as path => English line.
     *
     * @return array<string, string>
     */
    private function wantedClips(string $root): array
    {
        $wanted = [];

        foreach (glob($root.'/class-*/*', GLOB_ONLYDIR) ?: [] as $folder) {
            foreach (LessonFile::paths($folder) as $path) {
                foreach (LessonClips::lines(LessonFile::read($path)->blocks) as $en) {
                    $wanted[LessonClips::path(dirname($path), $en)] = LessonClips::text($en);
                }
            }
        }

        ksort($wanted);

        return $wanted;
    }

    /**
     * Makes one clip and saves it if it suits a slow phone.
     *
     * @return string|null The problem, or null when the clip is saved.
     */
    private function make(string $voice, string $en, string $path): ?string
    {
        $wav = tempnam(sys_get_temp_dir(), 'clip').'.wav';
        $mp3 = substr($wav, 0, -4).'.mp3';

        try {
            // A line without an ending mark, often one word, makes the voice drag on.
            $spoken = Process::timeout(120)->input(preg_match('/[.!?]$/', $en) ? $en : rtrim($en, ',;: ').'.')->run([
                (string) config('services.piper.command'), '--model', $voice,
                '--length-scale', (string) config('services.piper.length_scale'),
                '--output_file', $wav,
            ]);

            if (! $spoken->successful() || ! is_file($wav)) {
                return __('ops.audio.failed', ['error' => trim($spoken->errorOutput()) ?: 'piper']);
            }

            // One channel at 32 kbps: a few kilobytes a line, clear enough for speech.
            $encoded = Process::timeout(60)->run([
                (string) config('services.piper.lame'), '--quiet', '-m', 'm', '-b', '32', '--resample', '22.05', $wav, $mp3,
            ]);

            $bytes = $encoded->successful() && is_file($mp3) ? (string) file_get_contents($mp3) : '';

            if ($bytes === '') {
                return __('ops.audio.failed', ['error' => trim($encoded->errorOutput()) ?: 'lame']);
            }
        } finally {
            foreach ([$wav, $mp3, substr($wav, 0, -4)] as $temporary) {
                if (is_file($temporary)) {
                    unlink($temporary);
                }
            }
        }

        $problem = AudioCheck::problem($bytes);

        if ($problem !== null) {
            return __('ops.audio.bad_clip', ['error' => $problem]);
        }

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, $bytes);

        return null;
    }

    /**
     * Reports, or with --prune deletes, clips no line uses any more.
     *
     * @param  array<string, string>  $wanted
     */
    private function cleanUp(string $root, array $wanted, bool $dryRun): void
    {
        $unused = array_values(array_filter(
            glob($root.'/class-*/*/*/'.LessonClips::FOLDER.'/*.mp3') ?: [],
            fn (string $path): bool => ! isset($wanted[$path]),
        ));

        if ($unused === []) {
            return;
        }

        if (! $this->option('prune') || $dryRun) {
            $this->warn(__('ops.audio.unused', ['count' => count($unused)]));

            return;
        }

        array_map(unlink(...), $unused);
        $this->info(__('ops.audio.removed', ['count' => count($unused)]));
    }
}

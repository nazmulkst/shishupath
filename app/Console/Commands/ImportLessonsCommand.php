<?php

namespace App\Console\Commands;

use App\Actions\Lessons\ImportLesson;
use App\Models\Chapter;
use App\Support\LessonFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Brings the lesson files into the admin panel as "in review". Children
 * see nothing new until a reviewer or admin publishes. Safe to run again.
 */
class ImportLessonsCommand extends Command
{
    protected $signature = 'shishupath:import-lessons
        {--dry-run : Show what would happen without saving}
        {--path= : Folder that holds class-N/subject/chapter/*.json (default: database/content)}';

    protected $description = 'Import lesson files for review; never publishes and never overwrites staff edits';

    public function handle(ImportLesson $import): int
    {
        $root = rtrim((string) ($this->option('path') ?: database_path('content')), '/');
        $rows = [];

        try {
            // Every file is checked before anything is saved.
            $files = [];

            foreach (glob($root.'/class-*/*', GLOB_ONLYDIR) ?: [] as $folder) {
                foreach (LessonFile::paths($folder) as $path) {
                    $file = LessonFile::read($path);
                    $files[] = [$this->chapter($folder, $file->chapter), $file];
                }
            }
        } catch (InvalidArgumentException $e) {
            $this->error(__('ops.import.bad_file', ['error' => $e->getMessage()]));

            return self::FAILURE;
        }

        DB::beginTransaction();

        foreach ($files as [$chapter, $file]) {
            $outcome = $import->handle($chapter, $file->kind, $file->slug, $file->title, $file->position, $file->blocks);
            $rows[] = [$chapter->title, $file->title, __('ops.import.'.$outcome)];
        }

        $this->option('dry-run') ? DB::rollBack() : DB::commit();

        $this->table([__('ops.import.chapter'), __('ops.import.lesson'), __('ops.import.outcome')], $rows);
        $this->info(__($this->option('dry-run') ? 'ops.import.dry_run' : 'ops.import.done'));

        return self::SUCCESS;
    }

    private function chapter(string $folder, string $slug): Chapter
    {
        $subject = basename($folder);
        $level = (int) substr(basename(dirname($folder)), strlen('class-'));

        return Chapter::query()
            ->where('slug', $slug)
            ->whereHas('course', fn ($course) => $course
                ->whereRelation('curriculumYear', 'is_current', true)
                ->whereRelation('schoolClass', 'level', $level)
                ->whereRelation('subject', 'slug', $subject))
            ->first() ?? throw new InvalidArgumentException("class-{$level}/{$subject}/{$slug}: ".__('ops.import.no_chapter'));
    }
}

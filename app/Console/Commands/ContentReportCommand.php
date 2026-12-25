<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\DB;

/**
 * Prints counts and a fingerprint of the published content, so a restored
 * backup can be compared with the live database. Never prints personal data:
 * no names, no emails, nothing from the users table but a count.
 */
class ContentReportCommand extends Command
{
    protected $signature = 'shishupath:content-report {--database= : The database connection to report on}';

    protected $description = 'Counts and a fingerprint of the content, for backup restore drills';

    public function handle(): int
    {
        $db = DB::connection($this->option('database') ?: null);

        $latestPublish = $db->table('lesson_versions')->max('published_at');

        $this->table([__('ops.report.item'), __('ops.report.value')], [
            [__('ops.report.curriculum_years'), $db->table('curriculum_years')->count()],
            [__('ops.report.courses'), $db->table('courses')->count()],
            [__('ops.report.chapters'), $db->table('chapters')->count()],
            [__('ops.report.lessons'), $db->table('lessons')->where('kind', 'lesson')->count()],
            [__('ops.report.live_lessons'), $db->table('lessons')->where('kind', 'lesson')->whereNotNull('published_version_id')->count()],
            [__('ops.report.live_quizzes'), $db->table('lessons')->where('kind', 'quiz')->whereNotNull('published_version_id')->count()],
            [__('ops.report.lesson_blocks'), $db->table('lesson_blocks')->count()],
            [__('ops.report.versions'), $db->table('lesson_versions')->count()],
            [__('ops.report.audio_files'), $db->table('media')->where('mime_type', 'audio/mpeg')->count()],
            [__('ops.report.audio_bytes'), (int) $db->table('media_contents')->sum($db->raw('octet_length(content)'))],
            [__('ops.report.staff'), $db->table('users')->whereNotNull('role')->count()],
            [__('ops.report.latest_publish'), $latestPublish ?? '-'],
            [__('ops.report.latest_migration'), $db->table('migrations')->max('migration') ?? '-'],
            [__('ops.report.fingerprint'), $this->fingerprint($db)],
        ]);

        return self::SUCCESS;
    }

    /**
     * One hash over every published version and every stored file, so two
     * databases with the same counts but different content still differ.
     */
    private function fingerprint(ConnectionInterface $db): string
    {
        $row = $db->selectOne(<<<'SQL'
            select md5(coalesce(string_agg(
                id || ':' || lesson_id || ':' || version || ':' || md5(title || blocks::text),
                ',' order by id
            ), '')) as hash
            from lesson_versions
            SQL);

        $media = $db->selectOne(<<<'SQL'
            select md5(coalesce(string_agg(
                m.id || ':' || coalesce(m.sha256, '') || ':' || md5(coalesce(c.content, ''::bytea)),
                ',' order by m.id
            ), '')) as hash
            from media m left join media_contents c on c.media_id = m.id
            SQL);

        return substr(md5($row->hash.$media->hash), 0, 16);
    }
}

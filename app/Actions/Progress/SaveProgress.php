<?php

namespace App\Actions\Progress;

use App\Enums\LessonKind;
use App\Models\ChildProfile;
use App\Models\LessonVersion;
use App\Support\PracticeAnswer;
use App\Support\QuizScore;
use App\Support\VersionQuestions;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Saves what a phone collected (resources/js/progress.js) to one child.
 *
 * Safe to repeat: the same data twice changes nothing. An item that makes
 * no sense is skipped, not refused, so one bad item can't block the rest
 * on that phone for ever. Quizzes are scored here; a score sent by the
 * phone is never read.
 */
class SaveProgress
{
    /**
     * @param  array<mixed>  $lessons
     * @param  array<mixed>  $attempts
     */
    public function handle(ChildProfile $child, array $lessons, array $attempts): void
    {
        DB::transaction(function () use ($child, $lessons, $attempts): void {
            // Two phones, or two tabs, take turns.
            ChildProfile::query()->whereKey($child->id)->lockForUpdate()->firstOrFail();

            foreach ($lessons as $item) {
                if (is_array($item)) {
                    $this->saveLesson($child, $item);
                }
            }

            foreach ($attempts as $item) {
                if (is_array($item)) {
                    $this->saveAttempt($child, $item);
                }
            }
        });
    }

    /**
     * @param  array<mixed>  $item
     */
    private function saveLesson(ChildProfile $child, array $item): void
    {
        $version = $this->version($item, LessonKind::Lesson);

        // A lesson has far fewer questions; a longer list is not from our page.
        if ($version === null || ! is_array($item['right'] ?? null) || count($item['right']) > 100) {
            return;
        }

        $all = VersionQuestions::practiceKeys($version);
        $right = array_values(array_intersect($all, array_filter($item['right'], is_string(...))));

        $progress = $child->lessonProgress()->firstOrNew(['lesson_id' => $version->lesson_id]);

        // Once done, always done, even after the lesson is improved.
        if ($progress->completed_at !== null) {
            return;
        }

        if ($progress->exists && $progress->lesson_version_id === $version->id) {
            $right = array_values(array_intersect($all, [...$progress->right_questions, ...$right]));
        } elseif ($progress->exists && $progress->lesson_version_id > $version->id) {
            // An old page finished on this phone still counts as done;
            // half of an old page doesn't replace newer work.
            if (count($right) < count($all)) {
                return;
            }
        }

        $progress->fill([
            'lesson_version_id' => $version->id,
            'right_questions' => $right,
            'completed_at' => count($right) === count($all) ? now() : null,
        ])->save();
    }

    /**
     * @param  array<mixed>  $item
     */
    private function saveAttempt(ChildProfile $child, array $item): void
    {
        $version = $this->version($item, LessonKind::Quiz);
        $id = $item['attempt'] ?? null;

        if ($version === null || ! is_string($id) || ! Str::isUuid($id) || ! is_array($item['answers'] ?? null) || count($item['answers']) > 50) {
            return;
        }

        $questions = VersionQuestions::quiz($version);
        $answers = [];

        foreach (array_keys($questions) as $index) {
            $answer = $item['answers'][$index] ?? null;
            $answers[$index] = is_string($answer) && mb_strlen($answer) <= 20 ? $answer : '';
        }

        if ($questions === [] || QuizScore::problems($questions, $answers) !== []) {
            return;
        }

        $score = QuizScore::score($questions, $answers);

        $saved = DB::table('quiz_attempts')->insertOrIgnore([
            'attempt_id' => Str::lower($id),
            'child_profile_id' => $child->id,
            'lesson_id' => $version->lesson_id,
            'lesson_version_id' => $version->id,
            'right_count' => $score['right'],
            'question_count' => $score['total'],
            'stars' => $score['stars'],
            'finished_at' => $this->finishedAt($item['at'] ?? null),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        if ($saved === 0) {
            return;
        }

        $attempt = DB::table('quiz_attempts')->where('attempt_id', Str::lower($id))->value('id');

        DB::table('attempt_answers')->insert(array_map(fn (int $index): array => [
            'quiz_attempt_id' => $attempt,
            'question_index' => $index,
            'answer' => $questions[$index]['kind'] === 'number'
                ? (string) PracticeAnswer::normalise($answers[$index])
                : (string) (int) $answers[$index],
            'is_correct' => $score['results'][$index]['correct'],
        ], array_keys($questions)));
    }

    /**
     * A version children really saw. Versions exist only after publishing.
     *
     * @param  array<mixed>  $item
     */
    private function version(array $item, LessonKind $kind): ?LessonVersion
    {
        foreach (['lesson', 'version'] as $field) {
            if (! is_int($item[$field] ?? null) || $item[$field] < 1 || $item[$field] > 2147483647) {
                return null;
            }
        }

        return LessonVersion::query()
            ->where('lesson_id', $item['lesson'])
            ->where('version', $item['version'])
            ->whereRelation('lesson', 'kind', $kind)
            ->first();
    }

    /**
     * The phone's clock (milliseconds), unless it is plainly wrong.
     */
    private function finishedAt(mixed $at): Carbon
    {
        $now = now();

        if (! is_int($at) || $at < $now->copy()->subYear()->getTimestampMs() || $at > $now->getTimestampMs()) {
            return $now;
        }

        return Carbon::createFromTimestampMs($at, config('app.timezone'));
    }
}

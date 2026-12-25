<?php

namespace Tests\Feature\Progress;

use App\Enums\LessonKind;
use App\Models\ChildProfile;
use App\Models\Lesson;
use App\Models\LessonVersion;
use App\Models\User;
use App\Support\VersionQuestions;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\Feature\Parents\Concerns;

/**
 * The seeded multiplication chapter: two lessons and a quiz of five
 * questions, all right with ALL_RIGHT.
 */
trait ProgressConcerns
{
    use Concerns;

    protected const ALL_RIGHT = ['24', '2', '6', '85', '1'];

    protected function seedChapter(): void
    {
        $this->seed(DatabaseSeeder::class);
    }

    protected function lesson(string $slug = 'equal-groups'): Lesson
    {
        return Lesson::query()->where('slug', $slug)->whereRelation('chapter', 'slug', 'multiplication')->with('publishedVersion')->firstOrFail();
    }

    protected function quiz(): Lesson
    {
        return Lesson::query()->where('kind', LessonKind::Quiz)->whereRelation('chapter', 'slug', 'multiplication')->with('publishedVersion')->firstOrFail();
    }

    protected function liveVersion(Lesson $lesson): LessonVersion
    {
        return $lesson->publishedVersion ?? throw new \LogicException('Not live');
    }

    /**
     * @param  list<string>|null  $right  All practice questions when null.
     * @return array<string, mixed>
     */
    protected function lessonItem(Lesson $lesson, ?array $right = null): array
    {
        $version = $this->liveVersion($lesson);

        return ['lesson' => $lesson->id, 'version' => $version->version, 'right' => $right ?? VersionQuestions::practiceKeys($version)];
    }

    /**
     * @param  list<string>  $answers
     * @return array<string, mixed>
     */
    protected function attemptItem(array $answers = self::ALL_RIGHT, ?string $id = null): array
    {
        $quiz = $this->quiz();

        return ['attempt' => $id ?? (string) Str::uuid(), 'lesson' => $quiz->id, 'version' => $this->liveVersion($quiz)->version, 'answers' => $answers, 'at' => now()->getTimestampMs()];
    }

    protected function childOf(User $parent): ChildProfile
    {
        return ChildProfile::factory()->for($parent)->create();
    }

    /**
     * @param  list<array<string, mixed>>  $lessons
     * @param  list<array<string, mixed>>  $attempts
     */
    protected function sendProgress(ChildProfile $child, array $lessons = [], array $attempts = []): TestResponse
    {
        return $this->postJson("/parent/children/{$child->id}/progress", ['lessons' => $lessons, 'attempts' => $attempts]);
    }
}

<?php

namespace Tests\Feature\Lessons;

use App\Actions\Lessons\SaveLesson;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\User;

trait Concerns
{
    /**
     * @param  list<array{type: string, data: array<string, mixed>}>|null  $blocks
     */
    protected function saveLesson(User $user, ?Lesson $lesson = null, ?array $blocks = null, string $title = 'পরীক্ষার পাঠ'): Lesson
    {
        $attributes = [
            'chapter_id' => $lesson === null ? Chapter::factory()->create()->id : $lesson->chapter_id,
            'slug' => $lesson === null ? 'test-lesson' : $lesson->slug,
            'title' => $title,
            'position' => 1,
        ];

        return app(SaveLesson::class)->handle($user, $lesson, $attributes, $blocks ?? [
            ['type' => 'story', 'data' => ['text' => 'প্রথম গল্প']],
        ]);
    }
}

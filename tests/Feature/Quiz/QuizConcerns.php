<?php

namespace Tests\Feature\Quiz;

use App\Actions\Lessons\SaveLesson;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\User;

trait QuizConcerns
{
    /**
     * @param  list<array{type: string, data: array<string, mixed>}>|null  $blocks
     * @param  array<string, mixed>  $attributes
     */
    protected function saveQuiz(User $user, Chapter $chapter, ?array $blocks = null, ?Lesson $quiz = null, array $attributes = []): Lesson
    {
        return app(SaveLesson::class)->handle(
            $user,
            $quiz,
            $attributes + ['chapter_id' => $chapter->id, 'title' => 'পরীক্ষার কুইজ', 'kind' => 'quiz'],
            $blocks ?? [$this->quizBlock()],
        );
    }

    /**
     * Question N is "N × 2", answered by 2N.
     *
     * @return array{type: string, data: array<string, mixed>}
     */
    protected function quizBlock(int $count = 3): array
    {
        return ['type' => 'quiz', 'data' => ['questions' => array_map(fn (int $n): array => [
            'kind' => 'number',
            'prompt' => "{$n} × 2 = ?",
            'answer' => (string) ($n * 2),
            'hint' => 'ইঙ্গিত',
            'explain' => 'ব্যাখ্যা',
        ], $count === 0 ? [] : range(1, $count))]];
    }
}

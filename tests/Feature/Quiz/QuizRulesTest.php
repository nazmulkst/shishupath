<?php

namespace Tests\Feature\Quiz;

use App\Actions\Lessons\PublishLesson;
use App\Actions\Lessons\SaveLesson;
use App\Actions\Lessons\SubmitLessonForReview;
use App\Enums\LessonKind;
use App\Filament\Resources\Lessons\Pages\CreateLesson;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class QuizRulesTest extends TestCase
{
    use QuizConcerns;
    use RefreshDatabase;

    private User $editor;

    private Chapter $chapter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->editor = User::factory()->editor()->create();
        $this->chapter = Chapter::factory()->create();
    }

    public function test_a_quiz_is_saved_with_the_fixed_slug_and_position(): void
    {
        $quiz = $this->saveQuiz($this->editor, $this->chapter, attributes: ['slug' => 'something-else', 'position' => 1]);

        $this->assertSame(LessonKind::Quiz, $quiz->kind);
        $this->assertSame(LessonKind::QUIZ_SLUG, $quiz->slug);
        $this->assertSame(LessonKind::QUIZ_POSITION, $quiz->position);
    }

    public function test_three_to_ten_questions_are_allowed(): void
    {
        $this->assertRefused('blocks.0.questions', fn () => $this->saveQuiz($this->editor, $this->chapter, [$this->quizBlock(2)]));
        $this->assertRefused('blocks.0.questions', fn () => $this->saveQuiz($this->editor, $this->chapter, [$this->quizBlock(11)]));
        $this->assertSame(0, Lesson::count());

        $this->saveQuiz($this->editor, $this->chapter, [$this->quizBlock(10)]);
        $this->assertSame(1, Lesson::count());
    }

    public function test_a_quiz_holds_one_quiz_block_and_nothing_else(): void
    {
        $story = ['type' => 'story', 'data' => ['text' => 'গল্প']];

        foreach ([[], [$story], [$story, $this->quizBlock()], [$this->quizBlock(), $this->quizBlock()]] as $blocks) {
            $this->assertRefused('blocks', fn () => $this->saveQuiz($this->editor, $this->chapter, $blocks));
        }
    }

    public function test_a_lesson_cannot_hold_a_quiz_block_or_use_the_quiz_slug(): void
    {
        $lesson = fn (string $slug, array $blocks) => app(SaveLesson::class)->handle(
            $this->editor,
            null,
            ['chapter_id' => $this->chapter->id, 'title' => 'পাঠ', 'slug' => $slug, 'position' => 1],
            $blocks,
        );

        $this->assertRefused('blocks', fn () => $lesson('a-lesson', [$this->quizBlock()]));
        $this->assertRefused('slug', fn () => $lesson('quiz', [['type' => 'story', 'data' => ['text' => 'গল্প']]]));
    }

    public function test_a_chapter_has_only_one_quiz(): void
    {
        $this->saveQuiz($this->editor, $this->chapter);
        $this->assertRefused('chapter_id', fn () => $this->saveQuiz($this->editor, $this->chapter));

        // Nor can a quiz be moved into a chapter that has one.
        $other = $this->saveQuiz($this->editor, Chapter::factory()->create());
        $this->assertRefused('chapter_id', fn () => $this->saveQuiz($this->editor, $this->chapter, quiz: $other));
    }

    public function test_the_database_refuses_a_second_quiz_too(): void
    {
        $this->saveQuiz($this->editor, $this->chapter);

        $this->expectException(UniqueConstraintViolationException::class);
        Lesson::factory()->for($this->chapter)->create(['kind' => LessonKind::Quiz, 'slug' => LessonKind::QUIZ_SLUG]);
    }

    public function test_the_kind_never_changes(): void
    {
        $quiz = $this->saveQuiz($this->editor, $this->chapter);

        $this->assertRefused('kind', fn () => $this->saveQuiz($this->editor, $this->chapter, quiz: $quiz, attributes: ['kind' => 'lesson']));
        $this->assertRefused('kind', fn () => $this->saveQuiz($this->editor, $this->chapter, attributes: ['kind' => 'exam']));
    }

    public function test_an_editor_cannot_publish_a_quiz_but_a_reviewer_can(): void
    {
        $quiz = $this->saveQuiz($this->editor, $this->chapter);
        app(SubmitLessonForReview::class)->handle($this->editor, $quiz);
        $quiz->refresh();

        try {
            app(PublishLesson::class)->handle($this->editor, $quiz);
            $this->fail('An editor published a quiz.');
        } catch (AuthorizationException) {
            $this->assertFalse($quiz->refresh()->isLive());
        }

        app(PublishLesson::class)->handle(User::factory()->reviewer()->create(), $quiz);
        $this->assertTrue($quiz->refresh()->isLive());
    }

    public function test_an_editor_writes_a_quiz_in_the_panel(): void
    {
        $this->actingAs($this->editor);

        Livewire::test(CreateLesson::class)
            ->assertFormFieldVisible('slug')
            ->fillForm(['kind' => 'quiz'])
            ->assertFormFieldHidden('slug')
            ->assertFormFieldHidden('position')
            ->fillForm([
                'chapter_id' => $this->chapter->id,
                'title' => 'নতুন কুইজ',
                'content_blocks' => [$this->quizBlock()],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $quiz = Lesson::sole();
        $this->assertSame(LessonKind::Quiz, $quiz->kind);
        $this->assertCount(3, $quiz->blocks()->sole()->content['questions']);

        Livewire::test(EditLesson::class, ['record' => $quiz->getRouteKey()])
            ->assertFormFieldDisabled('kind')
            ->fillForm(['title' => 'বদলানো কুইজ'])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('বদলানো কুইজ', $quiz->refresh()->title);
        $this->assertSame(LessonKind::Quiz, $quiz->kind);
    }

    public function test_staff_can_try_the_draft_quiz_in_the_preview(): void
    {
        $quiz = $this->saveQuiz($this->editor, $this->chapter);
        $this->withoutVite();
        $this->actingAs($this->editor);
        $url = "/admin/lessons/{$quiz->id}/preview";

        $this->get($url)->assertOk()
            ->assertSee('name="_token"', false)
            ->assertSee('name="answers[2]"', false)
            ->assertDontSee('ব্যাখ্যা');

        $this->post($url, ['answers' => ['2', '4', '7']])->assertOk()->assertSee('৩টির মধ্যে ২টি ঠিক');
    }

    private function assertRefused(string $field, callable $save): void
    {
        try {
            $save();
        } catch (ValidationException $e) {
            $this->assertSame([$field], array_keys($e->errors()));

            return;
        }

        $this->fail("Should be refused because of {$field}.");
    }
}

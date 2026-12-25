<?php

namespace Tests\Feature\Lessons;

use App\Enums\BlockType;
use App\Enums\LessonStatus;
use App\Filament\Resources\Lessons\Pages\CreateLesson;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Models\Chapter;
use App\Models\Lesson;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class LessonEditorTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    public function test_an_editor_creates_a_lesson_with_blocks_in_order(): void
    {
        $editor = User::factory()->editor()->create();
        $chapter = Chapter::factory()->create();
        $this->actingAs($editor);

        Livewire::test(CreateLesson::class)
            ->fillForm([
                'chapter_id' => $chapter->id,
                'title' => 'নতুন পাঠ',
                'slug' => 'new-lesson',
                'position' => 1,
                'content_blocks' => [
                    ['type' => 'story', 'data' => ['text' => 'একটি গল্প']],
                    ['type' => 'summary', 'data' => ['items' => [['item' => 'প্রথম কথা'], ['item' => 'দ্বিতীয় কথা']]]],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $lesson = Lesson::where('slug', 'new-lesson')->sole();
        $this->assertSame($editor->id, $lesson->created_by);
        $this->assertSame([BlockType::Story, BlockType::Summary], $lesson->blocks->pluck('type')->all());
        $this->assertSame(['প্রথম কথা', 'দ্বিতীয় কথা'], $lesson->blocks[1]->content['items']);
    }

    public function test_an_invalid_block_is_rejected(): void
    {
        $editor = User::factory()->editor()->create();
        $this->actingAs($editor);

        Livewire::test(CreateLesson::class)
            ->fillForm([
                'chapter_id' => Chapter::factory()->create()->id,
                'title' => 'নতুন পাঠ',
                'slug' => 'new-lesson',
                'position' => 1,
                'content_blocks' => [['type' => 'story', 'data' => ['text' => '']]],
            ])
            ->call('create')
            ->assertHasFormErrors();

        $this->assertSame(0, Lesson::count());
    }

    public function test_editing_replaces_the_blocks(): void
    {
        $editor = User::factory()->editor()->create();
        $lesson = $this->saveLesson($editor);
        $this->actingAs($editor);

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->assertFormSet(['title' => 'পরীক্ষার পাঠ'])
            ->fillForm(['content_blocks' => [['type' => 'explanation', 'data' => ['text' => 'নতুন ব্যাখ্যা']]]])
            ->call('save')
            ->assertHasNoFormErrors();

        $blocks = $lesson->fresh()?->blocks;
        $this->assertCount(1, $blocks ?? []);
        $this->assertSame('নতুন ব্যাখ্যা', $blocks?->first()?->content['text']);
    }

    public function test_saving_a_sample_lesson_unchanged_keeps_it_published(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::factory()->editor()->create());

        foreach (Lesson::all() as $lesson) {
            $before = $lesson->blocks()->pluck('content')->all();

            Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
                ->call('save')
                ->assertHasNoFormErrors();

            $lesson->refresh();
            $this->assertSame(LessonStatus::Published, $lesson->status, $lesson->slug);
            $this->assertSame($before, $lesson->blocks()->pluck('content')->all(), $lesson->slug);
        }
    }

    public function test_the_editor_keeps_every_kind_of_picture_as_it_was(): void
    {
        $editor = User::factory()->editor()->create();
        $this->actingAs($editor);

        $lesson = $this->saveLesson($editor, blocks: array_values(array_map(
            fn (array $picture): array => ['type' => 'visual', 'data' => ['caption' => 'ছবি', 'diagram' => $picture[0]]],
            DiagramTest::pictures(),
        )));
        $before = $lesson->blocks()->pluck('content')->all();
        $this->assertCount(count(DiagramTest::pictures()), $before);

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame($before, $lesson->blocks()->pluck('content')->all());
    }

    public function test_an_editor_does_not_see_the_publish_action(): void
    {
        $editor = User::factory()->editor()->create();
        $lesson = Lesson::factory()->inReview()->create();
        $this->actingAs($editor);

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->assertActionHidden('publish')
            ->assertActionHidden('requestChanges');
    }

    public function test_a_reviewer_publishes_from_the_edit_page(): void
    {
        $reviewer = User::factory()->reviewer()->create();
        $lesson = Lesson::factory()->inReview()->create();
        $this->actingAs($reviewer);

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->assertActionVisible('publish')
            ->callAction('publish');

        $this->assertTrue($lesson->fresh()?->isLive());
    }
}

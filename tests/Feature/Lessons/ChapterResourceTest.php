<?php

namespace Tests\Feature\Lessons;

use App\Filament\Resources\Chapters\Pages\CreateChapter;
use App\Filament\Resources\Chapters\Pages\EditChapter;
use App\Models\Chapter;
use App\Models\Course;
use App\Models\Lesson;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ChapterResourceTest extends TestCase
{
    use RefreshDatabase;

    public function test_an_editor_can_create_a_chapter(): void
    {
        $this->actingAs(User::factory()->editor()->create());
        $course = Course::factory()->create();

        Livewire::test(CreateChapter::class)
            ->fillForm(['course_id' => $course->id, 'title' => 'ভাগ', 'slug' => 'division', 'position' => 4])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('chapters', ['course_id' => $course->id, 'slug' => 'division']);
    }

    public function test_an_editor_cannot_delete_a_chapter(): void
    {
        $this->actingAs(User::factory()->editor()->create());
        $chapter = Chapter::factory()->create();

        Livewire::test(EditChapter::class, ['record' => $chapter->getRouteKey()])
            ->assertActionHidden(DeleteAction::class);
    }

    public function test_a_chapter_with_lessons_is_not_deleted(): void
    {
        $this->actingAs(User::factory()->admin()->create());
        $chapter = Chapter::factory()->create();
        Lesson::factory()->for($chapter)->create();

        Livewire::test(EditChapter::class, ['record' => $chapter->getRouteKey()])
            ->callAction(DeleteAction::class)
            ->assertNotified();

        $this->assertModelExists($chapter);
    }
}

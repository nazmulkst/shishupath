<?php

namespace Tests\Feature\Lessons;

use App\Actions\Lessons\PublishLesson;
use App\Actions\Lessons\SubmitLessonForReview;
use App\Actions\Media\StoreAudio;
use App\Enums\ReviewAction;
use App\Filament\Resources\Lessons\Pages\EditLesson;
use App\Models\Lesson;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class AudioPublishTest extends TestCase
{
    use Concerns;
    use RefreshDatabase;

    private User $editor;

    private User $reviewer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->editor = User::factory()->editor()->create();
        $this->reviewer = User::factory()->reviewer()->create();
    }

    public function test_publishing_audio_needs_the_listened_confirmation(): void
    {
        $lesson = $this->audioLessonInReview($this->clip('times'));

        try {
            app(PublishLesson::class)->handle($this->reviewer, $lesson);
            $this->fail('Publishing audio without listening must be refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('audio_checked', $e->errors());
        }

        $this->assertFalse($lesson->fresh()?->isLive());

        app(PublishLesson::class)->handle($this->reviewer, $lesson, audioChecked: true);

        $lesson = $lesson->fresh();
        $this->assertTrue($lesson?->isLive());
        $review = $lesson?->reviews()->reorder('id', 'desc')->first();
        $this->assertSame(ReviewAction::Published, $review?->action);
        $this->assertSame(__('admin.lessons.audio_checked_note'), $review?->note);
    }

    public function test_an_audio_line_without_a_clip_cannot_be_published(): void
    {
        $lesson = $this->audioLessonInReview(null);

        try {
            app(PublishLesson::class)->handle($this->reviewer, $lesson, audioChecked: true);
            $this->fail('A line without a clip must block publishing.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('audio', $e->errors());
        }

        $this->assertFalse($lesson->fresh()?->isLive());
    }

    public function test_a_lesson_without_audio_publishes_as_before(): void
    {
        $lesson = $this->saveLesson($this->editor);
        app(SubmitLessonForReview::class)->handle($this->editor, $lesson);

        app(PublishLesson::class)->handle($this->reviewer, $lesson->fresh() ?? $lesson);

        $this->assertTrue($lesson->fresh()?->isLive());
    }

    public function test_a_clip_must_be_an_existing_audio_file(): void
    {
        $image = Media::factory()->create();

        $this->expectException(ValidationException::class);

        $this->saveLesson($this->editor, blocks: [
            ['type' => 'audio', 'data' => ['lines' => [['en' => 'times', 'audio' => $image->id]]]],
        ]);
    }

    public function test_the_publish_button_asks_for_the_listened_confirmation(): void
    {
        $lesson = $this->audioLessonInReview($this->clip('times'));
        $this->actingAs($this->reviewer);

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->callAction('publish', ['audio_checked' => false])
            ->assertHasActionErrors(['audio_checked' => 'accepted']);

        $this->assertFalse($lesson->fresh()?->isLive());

        Livewire::test(EditLesson::class, ['record' => $lesson->getRouteKey()])
            ->callAction('publish', ['audio_checked' => true])
            ->assertHasNoActionErrors();

        $this->assertTrue($lesson->fresh()?->isLive());
    }

    public function test_replacing_a_draft_clip_keeps_the_live_clip_playing(): void
    {
        $old = $this->clip('times');
        $lesson = $this->audioLessonInReview($old);
        app(PublishLesson::class)->handle($this->reviewer, $lesson, audioChecked: true);

        $new = $this->clip('multiply');
        $this->saveLesson($this->editor, $lesson->fresh(), [
            ['type' => 'audio', 'data' => ['lines' => [['en' => 'times', 'audio' => $new->id]]]],
        ]);

        $this->get(route('audio', $old->sha256))->assertOk();
        $this->get(route('audio', $new->sha256))->assertNotFound();
    }

    private function audioLessonInReview(?Media $clip): Lesson
    {
        $line = ['en' => 'times', 'bn' => 'গুণ'] + ($clip === null ? [] : ['audio' => (string) $clip->id]);

        $lesson = $this->saveLesson($this->editor, blocks: [
            ['type' => 'audio', 'data' => ['lines' => [$line]]],
        ]);
        app(SubmitLessonForReview::class)->handle($this->editor, $lesson);

        return $lesson->fresh() ?? $lesson;
    }

    private function clip(string $name): Media
    {
        return app(StoreAudio::class)->handle(
            $this->editor,
            (string) file_get_contents(database_path("seeders/audio/{$name}.mp3")),
        );
    }
}

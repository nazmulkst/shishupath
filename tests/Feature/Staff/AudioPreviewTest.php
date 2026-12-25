<?php

namespace Tests\Feature\Staff;

use App\Actions\Media\StoreAudio;
use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AudioPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_staff_can_play_a_draft_clip_that_is_not_public(): void
    {
        $clip = $this->draftClip();

        $this->get(route('audio', $clip->sha256))->assertNotFound();

        $this->actingAs(User::factory()->editor()->create())
            ->get(route('filament.admin.media.audio', $clip))
            ->assertOk()
            ->assertHeader('Content-Type', 'audio/mpeg')
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_a_guest_is_sent_to_the_login_page(): void
    {
        $this->get(route('filament.admin.media.audio', $this->draftClip()))
            ->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_someone_who_is_not_staff_is_refused(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('filament.admin.media.audio', $this->draftClip()))
            ->assertForbidden();
    }

    private function draftClip(): Media
    {
        return app(StoreAudio::class)->asSystem((string) file_get_contents(database_path('seeders/audio/times.mp3')));
    }
}

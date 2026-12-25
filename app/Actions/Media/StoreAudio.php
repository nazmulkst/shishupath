<?php

namespace App\Actions\Media;

use App\Models\Media;
use App\Models\User;
use App\Support\AudioCheck;
use App\Support\Mp3Info;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

/**
 * Stores an uploaded MP3 clip in the database. A media row never changes
 * after this: a new recording is a new row, so a live lesson keeps the
 * clip it was published with.
 */
class StoreAudio
{
    public function handle(User $user, string $bytes): Media
    {
        Gate::forUser($user)->authorize('create', Media::class);

        return $this->store($bytes);
    }

    /**
     * Seeding only: store sample clips with no staff user.
     */
    public function asSystem(string $bytes): Media
    {
        return $this->store($bytes);
    }

    private function store(string $bytes): Media
    {
        $problem = AudioCheck::problem($bytes);

        if ($problem !== null) {
            throw ValidationException::withMessages(['audio' => $problem]);
        }

        $sha256 = hash('sha256', $bytes);
        $existing = Media::query()->where('sha256', $sha256)->first();

        if ($existing !== null) {
            return $existing;
        }

        /** @var Mp3Info $info */
        $info = Mp3Info::fromBytes($bytes);

        return DB::transaction(function () use ($bytes, $sha256, $info): Media {
            $media = Media::create([
                'disk' => 'database',
                'path' => 'audio/'.$sha256.'.mp3',
                'mime_type' => 'audio/mpeg',
                'size_bytes' => strlen($bytes),
                'duration_ms' => $info->durationMs,
                'sha256' => $sha256,
            ]);

            // Base64 through SQL keeps binary bytes out of text parameters.
            DB::insert(
                "insert into media_contents (media_id, content) values (?, decode(?, 'base64'))",
                [$media->id, base64_encode($bytes)],
            );

            return $media;
        });
    }
}

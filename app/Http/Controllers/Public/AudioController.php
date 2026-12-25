<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Support\AudioFile;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Plays a clip that a published lesson uses. Draft clips are not public.
 */
class AudioController extends Controller
{
    public function __invoke(string $sha256): BinaryFileResponse
    {
        $media = Media::query()
            ->where('sha256', $sha256)
            ->where('mime_type', 'audio/mpeg')
            ->first();

        abort_if($media === null || ! $media->isLiveAudio(), 404);

        return AudioFile::response($media, public: true);
    }
}

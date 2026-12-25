<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Media;
use App\Support\AudioFile;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Staff can play any clip, including ones only a draft uses.
 */
class MediaAudioController extends Controller
{
    public function __invoke(Media $media): BinaryFileResponse
    {
        Gate::authorize('view', $media);

        abort_unless($media->mime_type === 'audio/mpeg' && $media->sha256 !== null, 404);

        return AudioFile::response($media, public: false);
    }
}

<?php

namespace App\Support;

use App\Models\Media;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Sends an audio clip from a disk copy of the database bytes. A file
 * response answers Range requests (206), which iOS Safari needs to play
 * audio and Android uses to seek. The disk copy is throwaway: if it is
 * missing, it is written again from the database.
 */
final class AudioFile
{
    public static function response(Media $media, bool $public): BinaryFileResponse
    {
        $response = new BinaryFileResponse(self::path($media), 200, [
            'Content-Type' => 'audio/mpeg',
        ], public: $public, autoEtag: false, autoLastModified: false);

        $response->setEtag((string) $media->sha256);

        if ($public) {
            // The URL holds the content hash, so the file behind it never changes.
            $response->headers->set('Cache-Control', 'public, max-age=31536000, immutable');
        } else {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }

    public static function path(Media $media): string
    {
        $sha256 = (string) $media->sha256;
        $path = storage_path('app/audio-cache/'.$sha256.'.mp3');

        if (is_file($path)) {
            return $path;
        }

        $bytes = $media->bytes();

        if ($bytes === null || hash('sha256', $bytes) !== $sha256) {
            throw new NotFoundHttpException;
        }

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0775, true);
        }

        // Write to a temporary name, then rename: a reader never sees half a file.
        $temporary = $path.'.'.bin2hex(random_bytes(6)).'.tmp';
        file_put_contents($temporary, $bytes);
        rename($temporary, $path);

        return $path;
    }
}

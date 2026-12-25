<?php

namespace App\Support;

/**
 * Limits that keep lesson audio quick on a slow phone connection.
 * Used by the upload field and again by StoreAudio on the server.
 */
final class AudioCheck
{
    public const MAX_BYTES = 150 * 1024;

    public const MAX_KBPS = 64;

    public const MAX_MS = 30_000;

    /**
     * The first problem with the file, as a Bangla message, or null if fine.
     */
    public static function problem(string $bytes): ?string
    {
        if ($bytes === '' || strlen($bytes) > self::MAX_BYTES) {
            return __('admin.audio.too_big', ['kb' => intdiv(self::MAX_BYTES, 1024)]);
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes);
        $info = Mp3Info::fromBytes($bytes);

        if ($mime !== 'audio/mpeg' || $info === null) {
            return __('admin.audio.not_mp3');
        }

        if ($info->bitrateKbps > self::MAX_KBPS) {
            return __('admin.audio.bitrate', ['kbps' => self::MAX_KBPS]);
        }

        if ($info->durationMs > self::MAX_MS) {
            return __('admin.audio.too_long', ['seconds' => intdiv(self::MAX_MS, 1000)]);
        }

        return null;
    }
}

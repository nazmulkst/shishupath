<?php

namespace App\Support;

/**
 * Reads the basic facts of an MP3 file (MPEG audio layer III) from its bytes:
 * bitrate, sample rate, channels and duration. Returns null for anything
 * that is not an MP3.
 */
final class Mp3Info
{
    /** Layer III bitrates in kbps, by MPEG version 1 and versions 2/2.5. */
    private const BITRATES_V1 = [0, 32, 40, 48, 56, 64, 80, 96, 112, 128, 160, 192, 224, 256, 320];

    private const BITRATES_V2 = [0, 8, 16, 24, 32, 40, 48, 56, 64, 80, 96, 112, 128, 144, 160];

    /** Sample rates in Hz by version bits (0 = 2.5, 2 = 2, 3 = 1). */
    private const SAMPLE_RATES = [
        0 => [11025, 12000, 8000],
        2 => [22050, 24000, 16000],
        3 => [44100, 48000, 32000],
    ];

    private function __construct(
        public readonly int $bitrateKbps,
        public readonly int $sampleRate,
        public readonly int $channels,
        public readonly int $durationMs,
    ) {}

    public static function fromBytes(string $bytes): ?self
    {
        $offset = self::skipId3($bytes);
        $length = strlen($bytes);

        // Find the first frame whose next frame also starts where expected.
        for ($scan = 0; $scan < 4096 && $offset + 4 <= $length; $scan++, $offset++) {
            $frame = self::frameAt($bytes, $offset);

            if ($frame === null) {
                continue;
            }

            $next = $offset + $frame['length'];

            if ($next + 4 <= $length && self::frameAt($bytes, $next) === null) {
                continue;
            }

            return self::build($bytes, $offset, $frame);
        }

        return null;
    }

    private static function skipId3(string $bytes): int
    {
        if (strlen($bytes) < 10 || substr($bytes, 0, 3) !== 'ID3') {
            return 0;
        }

        // Synchsafe size: 4 bytes of 7 bits each.
        $size = ((ord($bytes[6]) & 0x7F) << 21) | ((ord($bytes[7]) & 0x7F) << 14)
            | ((ord($bytes[8]) & 0x7F) << 7) | (ord($bytes[9]) & 0x7F);
        $footer = (ord($bytes[5]) & 0x10) !== 0 ? 10 : 0;

        return 10 + $size + $footer;
    }

    /**
     * @return array{version: int, bitrate: int, sampleRate: int, channels: int, length: int}|null
     */
    private static function frameAt(string $bytes, int $offset): ?array
    {
        if ($offset + 4 > strlen($bytes)) {
            return null;
        }

        $b1 = ord($bytes[$offset + 1]);
        $b2 = ord($bytes[$offset + 2]);
        $b3 = ord($bytes[$offset + 3]);

        // 11 sync bits, then version (not 1 = reserved) and layer (01 = layer III).
        if (ord($bytes[$offset]) !== 0xFF || ($b1 & 0xE0) !== 0xE0) {
            return null;
        }

        $version = ($b1 >> 3) & 0x03;
        $layer = ($b1 >> 1) & 0x03;
        $bitrateIndex = ($b2 >> 4) & 0x0F;
        $rateIndex = ($b2 >> 2) & 0x03;

        if ($version === 1 || $layer !== 1 || $bitrateIndex === 0 || $bitrateIndex === 15 || $rateIndex === 3) {
            return null;
        }

        $bitrate = ($version === 3 ? self::BITRATES_V1 : self::BITRATES_V2)[$bitrateIndex];
        $sampleRate = self::SAMPLE_RATES[$version][$rateIndex];
        $padding = ($b2 >> 1) & 0x01;
        $coefficient = $version === 3 ? 144 : 72;

        return [
            'version' => $version,
            'bitrate' => $bitrate,
            'sampleRate' => $sampleRate,
            'channels' => (($b3 >> 6) & 0x03) === 3 ? 1 : 2,
            'length' => intdiv($coefficient * $bitrate * 1000, $sampleRate) + $padding,
        ];
    }

    /**
     * @param  array{version: int, bitrate: int, sampleRate: int, channels: int, length: int}  $frame
     */
    private static function build(string $bytes, int $offset, array $frame): self
    {
        $samplesPerFrame = $frame['version'] === 3 ? 1152 : 576;
        $audioBytes = strlen($bytes) - $offset;

        // A Xing or Info header in the first frame gives the exact frame count.
        $sideInfo = $frame['version'] === 3
            ? ($frame['channels'] === 1 ? 17 : 32)
            : ($frame['channels'] === 1 ? 9 : 17);
        $tag = $offset + 4 + $sideInfo;
        $frames = null;

        if (in_array(substr($bytes, $tag, 4), ['Xing', 'Info'], true) && strlen($bytes) >= $tag + 12) {
            $flags = unpack('N', substr($bytes, $tag + 4, 4))[1];

            if (($flags & 0x01) !== 0) {
                $frames = unpack('N', substr($bytes, $tag + 8, 4))[1];
            }
        }

        $durationMs = $frames !== null && $frames > 0
            ? intdiv($frames * $samplesPerFrame * 1000, $frame['sampleRate'])
            : intdiv($audioBytes * 8, $frame['bitrate']);

        // The average bitrate also catches variable-bitrate files.
        $average = $durationMs > 0 ? (int) round($audioBytes * 8 / $durationMs) : $frame['bitrate'];

        return new self(
            bitrateKbps: max($frame['bitrate'], $average),
            sampleRate: $frame['sampleRate'],
            channels: $frame['channels'],
            durationMs: $durationMs,
        );
    }
}

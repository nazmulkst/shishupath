<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Models\Media;

/**
 * Adds a play URL to each audio line before a lesson is shown: the public
 * hashed URL for children, the staff-only URL in the preview.
 */
final class AudioSources
{
    /**
     * @param  array<int, array{type: string, content: array<mixed>}>  $blocks
     * @return array<int, array{type: string, content: array<mixed>}>
     */
    public static function attach(array $blocks, bool $preview): array
    {
        $ids = collect($blocks)
            ->filter(fn (array $block): bool => $block['type'] === BlockType::Audio->value)
            ->flatMap(fn (array $block): array => BlockType::audioIds($block['content']))
            ->unique()
            ->values();

        if ($ids->isEmpty()) {
            return $blocks;
        }

        $media = Media::query()->whereKey($ids)->whereNotNull('sha256')->get()->keyBy('id');

        foreach ($blocks as $b => $block) {
            if ($block['type'] !== BlockType::Audio->value || ! is_array($block['content']['lines'] ?? null)) {
                continue;
            }

            foreach ($block['content']['lines'] as $l => $line) {
                $clip = is_array($line) ? $media->get($line['audio'] ?? 0) : null;

                if ($clip instanceof Media) {
                    $blocks[$b]['content']['lines'][$l]['src'] = $preview
                        ? route('filament.admin.media.audio', $clip)
                        : route('audio', $clip->sha256);
                }
            }
        }

        return $blocks;
    }
}

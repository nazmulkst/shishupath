<?php

namespace App\Support;

use App\Enums\BlockType;
use App\Models\LessonVersion;

/**
 * The questions inside a published version.
 */
final class VersionQuestions
{
    /**
     * Keys of all practice questions, as on the page: "b3-q0" is the first
     * question of the fourth block.
     *
     * @return list<string>
     */
    public static function practiceKeys(LessonVersion $version): array
    {
        $keys = [];

        foreach ($version->blocks as $block => $item) {
            if ($item['type'] === BlockType::Practice->value) {
                foreach (array_keys($item['content']['questions'] ?? []) as $question) {
                    $keys[] = "b{$block}-q{$question}";
                }
            }
        }

        return $keys;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public static function quiz(LessonVersion $version): array
    {
        return collect($version->blocks)->firstWhere('type', BlockType::Quiz->value)['content']['questions'] ?? [];
    }
}

<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

/**
 * A chapter has many lessons and at most one quiz. Both are written,
 * reviewed and published the same way. The kind never changes.
 */
enum LessonKind: string implements HasColor, HasLabel
{
    case Lesson = 'lesson';
    case Quiz = 'quiz';

    /**
     * Every quiz has this slug, so the unique (chapter_id, slug) index
     * allows only one per chapter. Lessons may not use it.
     */
    public const QUIZ_SLUG = 'quiz';

    /**
     * A quiz comes after all lessons of its chapter.
     */
    public const QUIZ_POSITION = 1000;

    public function getLabel(): string
    {
        return __('admin.kinds.'.$this->value);
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Lesson => 'gray',
            self::Quiz => 'info',
        };
    }
}

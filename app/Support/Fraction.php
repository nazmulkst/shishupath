<?php

namespace App\Support;

/**
 * A fraction to draw, written "3/4". The top may be bigger than the bottom.
 */
final readonly class Fraction
{
    public const MAX_BOTTOM = 12;

    /** Whole bars or circles one fraction may fill. */
    public const MAX_WHOLES = 3;

    private function __construct(public int $top, public int $bottom) {}

    public static function parse(mixed $value): ?self
    {
        if (! is_string($value) || preg_match('~^(\d{1,2})/(\d{1,2})$~', $value, $match) !== 1) {
            return null;
        }

        $fraction = new self((int) $match[1], (int) $match[2]);

        return $fraction->bottom >= 1 && $fraction->bottom <= self::MAX_BOTTOM && $fraction->wholes() <= self::MAX_WHOLES ? $fraction : null;
    }

    /**
     * How many whole bars or circles it needs, at least one.
     */
    public function wholes(): int
    {
        return max(1, (int) ceil($this->top / $this->bottom));
    }
}

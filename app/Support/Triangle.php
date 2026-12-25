<?php

namespace App\Support;

/**
 * A triangle drawn to scale, from its three sides ("7 5 4": base, left,
 * right) or from the two angles on its base ("60 60").
 */
final readonly class Triangle
{
    private const LONGEST_SIDE = 20;

    private const SMALLEST_ANGLE = 20;

    /**
     * @param  list<array{float, float}>  $corners  Left, right and top corner; y grows upwards.
     * @param  list<string>  $labels  For sides: base, left, right. For angles: left, right, top.
     */
    private function __construct(public array $corners, public array $labels) {}

    /**
     * Null when no clear triangle can be drawn.
     */
    public static function parse(mixed $value, string $by): ?self
    {
        if (! is_string($value) || preg_match('/^\d{1,3}( \d{1,3}){1,2}$/', $value) !== 1) {
            return null;
        }

        $numbers = array_map(intval(...), explode(' ', $value));

        return match ([$by, count($numbers)]) {
            ['sides', 3] => self::fromSides(...$numbers),
            ['angles', 2] => self::fromAngles(...$numbers),
            default => null,
        };
    }

    private static function fromSides(int $base, int $left, int $right): ?self
    {
        $longest = max($base, $left, $right);

        // Two sides together must be longer than the third.
        if (min($base, $left, $right) < 1 || $longest > self::LONGEST_SIDE || $base + $left + $right <= 2 * $longest) {
            return null;
        }

        $x = ($base ** 2 + $left ** 2 - $right ** 2) / (2 * $base);
        $height = sqrt(max(0, $left ** 2 - $x ** 2));

        // Too flat to see.
        if ($height < $longest / 6) {
            return null;
        }

        return new self([[0.0, 0.0], [(float) $base, 0.0], [$x, $height]], [(string) $base, (string) $left, (string) $right]);
    }

    private static function fromAngles(int $left, int $right): ?self
    {
        $top = 180 - $left - $right;

        if (min($left, $right, $top) < self::SMALLEST_ANGLE) {
            return null;
        }

        $side = sin(deg2rad($right)) / sin(deg2rad($top));

        return new self(
            [[0.0, 0.0], [1.0, 0.0], [$side * cos(deg2rad($left)), $side * sin(deg2rad($left))]],
            [(string) $left, (string) $right, (string) $top],
        );
    }

    /**
     * The corners in a picture of the given size, y growing downwards.
     *
     * @return list<array{float, float}>
     */
    public function fit(float $width, float $height, float $margin): array
    {
        [$xs, $ys] = [array_column($this->corners, 0), array_column($this->corners, 1)];
        $scale = min(($width - 2 * $margin) / (max($xs) - min($xs)), ($height - 2 * $margin) / max($ys));
        $indent = ($width - $scale * (max($xs) - min($xs))) / 2;
        $floor = ($height + $scale * max($ys)) / 2;

        return array_map(fn (array $corner): array => [
            round($indent + $scale * ($corner[0] - min($xs)), 1),
            round($floor - $scale * $corner[1], 1),
        ], $this->corners);
    }
}

<?php

namespace App\Support;

/**
 * Factors and primes for the pictures, so a picture can never be wrong.
 */
final class Factors
{
    /**
     * Every way to write the number as a product of two, smaller one first.
     *
     * @return list<array{int, int}>
     */
    public static function pairs(int $number): array
    {
        $pairs = [];

        for ($factor = 1; $factor * $factor <= $number; $factor++) {
            if ($number % $factor === 0) {
                $pairs[] = [$factor, intdiv($number, $factor)];
            }
        }

        return $pairs;
    }

    public static function isPrime(int $number): bool
    {
        return $number > 1 && count(self::pairs($number)) === 1;
    }

    /**
     * The prime factors from small to large: 36 gives 2, 2, 3, 3.
     *
     * @return list<int>
     */
    public static function primes(int $number): array
    {
        $primes = [];

        for ($factor = 2; $number > 1; $factor++) {
            while ($number % $factor === 0) {
                $primes[] = $factor;
                $number = intdiv($number, $factor);
            }
        }

        return $primes;
    }
}

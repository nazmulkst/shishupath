<?php

namespace Tests\Support;

use App\Support\BanglaDigits;
use InvalidArgumentException;

/**
 * Works out the sums written in lesson text, in Bangla or English digits.
 */
final class Arithmetic
{
    /** @var list<string> */
    private array $tokens;

    private int $at = 0;

    private function __construct(string $expression)
    {
        preg_match_all('/\d+(?:\.\d+)?|[-+*\/()]|\S/', $expression, $matches);
        $this->tokens = $matches[0];
    }

    /**
     * @param  string  $expression  Plain sum with English digits, such as "15*8".
     */
    public static function evaluate(string $expression): float
    {
        $parser = new self($expression);
        $value = $parser->sum();

        if ($parser->at !== count($parser->tokens)) {
            throw new InvalidArgumentException("Cannot work out: {$expression}");
        }

        return $value;
    }

    /**
     * Every statement in the text with a number sum on each side of =, <,
     * > or their "not" forms, and whether it is true. Anything with a blank or a word on one
     * side is left out.
     *
     * @return array<string, bool>
     */
    public static function statements(string $text): array
    {
        $found = [];
        preg_match_all('/[\d.+\-*\/()=<>≠≮≯\s]+/u', self::normalise($text), $matches);

        foreach ($matches[0] as $run) {
            $parts = preg_split('/([=<>≠≮≯])/u', trim($run, " \n."), flags: PREG_SPLIT_DELIM_CAPTURE) ?: [];

            for ($i = 1; $i < count($parts); $i += 2) {
                try {
                    [$left, $right] = [self::evaluate($parts[$i - 1]), self::evaluate($parts[$i + 1])];
                } catch (InvalidArgumentException) {
                    continue;
                }

                $found[trim($parts[$i - 1]).' '.$parts[$i].' '.trim($parts[$i + 1])] = match ($parts[$i]) {
                    '=' => abs($left - $right) < 1e-9,
                    '≠' => abs($left - $right) >= 1e-9,
                    '<' => $left < $right,
                    '≮' => $left >= $right,
                    '≯' => $left <= $right,
                    default => $left > $right,
                };
            }
        }

        return $found;
    }

    private static function normalise(string $text): string
    {
        // A fraction with a blank in it is unknown as a whole.
        $text = (string) preg_replace('~(?:\d+ )?(?:☐/(?:\d+|☐)|\d+/☐)~u', '☐', BanglaDigits::toEnglish($text));

        // Any other fraction is one number ("1 3/4" is 1 + 3/4). Do this
        // before ÷ becomes / too.
        $text = (string) preg_replace('~(?<![\d.,/])(\d+) (\d+)/(\d+)~', '($1+$2/$3)', $text);
        $text = (string) preg_replace('~(?<![\d.,/+])(\d+)/(\d+)~', '($1/$2)', $text);

        // A hyphen joins words ("৩৫-এর"); the minus sign is "−".
        $text = str_replace(['-', '×', '÷', '−', '{', '}'], ['|', '*', '/', '-', '(', ')'], $text);

        $text = (string) preg_replace('/(?<=\d),(?=\d)/', '', $text);

        // A number with a blank in it ("৩,৪☐৬") is unknown as a whole.
        return (string) preg_replace('/\d*☐\d*/u', '☐', $text);
    }

    private function sum(): float
    {
        $value = $this->product();

        while (in_array($this->peek(), ['+', '-'], true)) {
            $value = $this->next() === '+' ? $value + $this->product() : $value - $this->product();
        }

        return $value;
    }

    private function product(): float
    {
        $value = $this->number();

        while (in_array($this->peek(), ['*', '/'], true)) {
            $value = $this->next() === '*' ? $value * $this->number() : $value / $this->number();
        }

        return $value;
    }

    private function number(): float
    {
        $token = $this->next();

        if ($token === '(') {
            $value = $this->sum();

            return $this->next() === ')' ? $value : throw new InvalidArgumentException('Missing )');
        }

        return is_numeric($token) ? (float) $token : throw new InvalidArgumentException('Expected a number');
    }

    private function peek(): ?string
    {
        return $this->tokens[$this->at] ?? null;
    }

    private function next(): ?string
    {
        return $this->tokens[$this->at++] ?? null;
    }
}

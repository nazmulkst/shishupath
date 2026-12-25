<?php

namespace Tests\Support;

use App\Support\BanglaDigits;
use InvalidArgumentException;

/**
 * Works out the sums written in lesson text, in Bangla or English digits.
 */
final class Arithmetic
{
    /**
     * How big each unit is, in the smallest unit of its kind.
     */
    private const UNITS = [
        'বর্গ সেমি' => 100, 'বর্গ মি' => 1000000, 'বর্গ মিটার' => 1000000,
        'কিমি' => 1000000, 'কিলোমিটার' => 1000000, 'মি' => 1000, 'মিটার' => 1000, 'সেমি' => 10, 'সেন্টিমিটার' => 10, 'মিমি' => 1, 'মিলিমিটার' => 1,
        'কেজি' => 1000, 'গ্রাম' => 1,
        'লিটার' => 1000, 'ডেলি' => 100, 'মিলি' => 1,
        'সপ্তাহ' => 604800, 'দিন' => 86400, 'ঘণ্টা' => 3600, 'মিনিট' => 60, 'সেকেন্ড' => 1,
        // Months differ in length, so they never equal a number of days.
        'বছর' => 12e9, 'মাস' => 1e9,
    ];

    /** @var list<string> */
    private array $tokens;

    private int $at = 0;

    private function __construct(string $expression)
    {
        preg_match_all('/\d+(?:\.\d+)?|[-+*\/()]|\S/', strtr($expression, '[]', '()'), $matches);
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
     * > or their "not" forms, and whether it is true. Sides with units
     * ("4 কিমি = 4000 মি") are compared too. Anything with a blank or a
     * word on one side is left out.
     *
     * @return array<string, bool>
     */
    public static function statements(string $text): array
    {
        $text = self::normalise($text);

        return [...self::compare($text, false), ...self::compare(self::withoutUnits($text), true)];
    }

    /**
     * @param  bool  $units  Only compare two sides that both had units, now in [ ].
     * @return array<string, bool>
     */
    private static function compare(string $text, bool $units): array
    {
        $found = [];
        preg_match_all('/[\d.+\-*\/()\[\]=<>≠≮≯\s]+/u', $text, $matches);

        foreach ($matches[0] as $run) {
            $parts = preg_split('/([=<>≠≮≯])/u', trim($run, " \n."), flags: PREG_SPLIT_DELIM_CAPTURE) ?: [];

            for ($i = 1; $i < count($parts); $i += 2) {
                if ($units && (! str_contains($parts[$i - 1], '[') || ! str_contains($parts[$i + 1], '['))) {
                    continue;
                }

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

    /**
     * "4 কিমি 800 মি" becomes "[4*1000000+800*1000]".
     */
    private static function withoutUnits(string $text): string
    {
        $names = array_keys(self::UNITS);
        usort($names, fn (string $a, string $b): int => strlen($b) <=> strlen($a));
        $amount = '\d+(?:\.\d+)? (?:'.implode('|', $names).')(?![\p{Bengali}])';

        // "24 সেমি ☐ মিমি" is unknown as a whole.
        $text = (string) preg_replace("/{$amount}(?: {$amount})* ☐/u", '☐', $text);

        return (string) preg_replace_callback("/{$amount}(?: {$amount})*/u", function (array $match): string {
            preg_match_all('/([\d.]+) (\D+?)(?= \d|$)/u', $match[0], $parts, PREG_SET_ORDER);

            return '['.implode('+', array_map(fn (array $part): string => $part[1].'*'.number_format(self::UNITS[$part[2]], 0, '', ''), $parts)).']';
        }, $text);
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
        $text = str_replace(['-', '×', '÷', '−', '{', '}', '°'], ['|', '*', '/', '-', '(', ')', ''], $text);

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

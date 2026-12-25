<?php

namespace Tests\Feature\Practice;

use App\Support\PracticeAnswer;
use Tests\TestCase;

/**
 * The same cases run in resources/js/practice.test.js, so the browser and
 * the server always give the same feedback.
 */
class PracticeAnswerTest extends TestCase
{
    public function test_normalise_matches_the_shared_cases(): void
    {
        foreach ($this->cases()['normalise'] as [$input, $expected]) {
            $this->assertSame($expected, PracticeAnswer::normalise($input), 'normalise('.json_encode($input, JSON_UNESCAPED_UNICODE).')');
        }
    }

    public function test_check_matches_the_shared_cases(): void
    {
        foreach ($this->cases()['check'] as $group) {
            foreach ($group['cases'] as [$given, $expected]) {
                $this->assertSame(
                    $expected,
                    PracticeAnswer::check($group['question'], $given),
                    $group['question']['kind'].': '.json_encode($given, JSON_UNESCAPED_UNICODE),
                );
            }
        }
    }

    /**
     * @return array{normalise: list<array{string, string|null}>, check: list<array{question: array<string, mixed>, cases: list<array{string, array{correct: bool, show: string}|null}>}>}
     */
    private function cases(): array
    {
        return json_decode((string) file_get_contents(base_path('tests/fixtures/practice-cases.json')), true, flags: JSON_THROW_ON_ERROR);
    }
}

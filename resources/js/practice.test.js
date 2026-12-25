// Run with: npm run test:js (Node's built-in test runner, no packages).
// Uses the same cases as tests/Feature/Practice/PracticeAnswerTest.php, so
// the browser and the server always agree.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import { check, normalise } from './practice.js';

const cases = JSON.parse(readFileSync(new URL('../../tests/fixtures/practice-cases.json', import.meta.url), 'utf8'));

test('normalise matches the shared cases', () => {
    for (const [input, expected] of cases.normalise) {
        assert.equal(normalise(input), expected, `normalise(${JSON.stringify(input)})`);
    }
});

test('check matches the shared cases', () => {
    for (const { question, cases: list } of cases.check) {
        for (const [given, expected] of list) {
            assert.deepEqual(check(question, given), expected, `${question.kind}: ${JSON.stringify(given)}`);
        }
    }
});

test('every Bangla digit maps to its English digit', () => {
    assert.equal(normalise('০১২৩৪৫৬৭৮৯'), '123456789');
});

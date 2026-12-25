import { test } from 'node:test';
import assert from 'node:assert/strict';
import * as P from './progress-store.js';

const memory = () => {
    const data = new Map();
    return { getItem: (k) => data.get(k) ?? null, setItem: (k, v) => data.set(k, v) };
};

test('a lesson is done when every practice question was right once', () => {
    const s = P.empty();
    assert.equal(P.recordRight(s, 7, 2, ['b1-q0', 'b1-q1'], 'b1-q0'), false);
    assert.equal(P.recordRight(s, 7, 2, ['b1-q0', 'b1-q1'], 'b1-q0'), false);
    assert.equal(P.recordRight(s, 7, 2, ['b1-q0', 'b1-q1'], 'b9-q9'), false);
    assert.equal(P.recordRight(s, 7, 2, ['b1-q0', 'b1-q1'], 'b1-q1'), true);
    assert.deepEqual(s.done, [7]);
    assert.equal(s.dirty, true);
});

test('a new version of a lesson starts its questions again', () => {
    const s = P.empty();
    P.recordRight(s, 7, 2, ['b1-q0', 'b1-q1'], 'b1-q0');
    P.recordRight(s, 7, 3, ['b1-q0', 'b2-q0'], 'b2-q0');
    assert.deepEqual(s.lessons[7], { version: 3, right: ['b2-q0'] });
});

test('quiz attempts keep the best stars and are never kept twice', () => {
    const s = P.empty();
    const a = { attempt: 'id-1', lesson: 9, version: 1, answers: ['1'], stars: 2, at: 1 };
    P.recordAttempt(s, a);
    P.recordAttempt(s, a);
    P.recordAttempt(s, { ...a, attempt: 'id-2', stars: 1 });
    assert.equal(s.attempts.length, 2);
    assert.equal(s.stars[9], 2);
    assert.equal('stars' in s.attempts[0], false, 'the phone never sends a score');
});

test('after saving, the server decides, and newer attempts wait', () => {
    const s = P.empty({ id: 1, url: '/x' });
    // Done on the phone: still sent, so the server learns it.
    P.recordRight(s, 7, 2, ['b1-q0'], 'b1-q0');
    P.recordRight(s, 8, 2, ['b1-q0', 'b1-q1'], 'b1-q0');
    P.recordAttempt(s, { attempt: 'a', lesson: 9, version: 1, answers: [], stars: 3, at: 1 });
    const sent = P.payload(s);
    assert.deepEqual(sent.lessons.map((l) => l.lesson), [7, 8]);
    P.recordAttempt(s, { attempt: 'b', lesson: 10, version: 1, answers: [], stars: 1, at: 2 });

    P.synced(s, sent, { done: [7, 5], stars: { 9: 3 } });
    assert.deepEqual(s.done, [7, 5]);
    assert.deepEqual(Object.keys(s.lessons), ['8']);
    assert.deepEqual(s.attempts.map((a) => a.attempt), ['b']);
    assert.deepEqual(s.stars, { 9: 3, 10: 1 });
    assert.equal(s.dirty, true);

    const t = P.empty({ id: 1, url: '/x' });
    P.recordRight(t, 8, 2, ['b1-q0', 'b1-q1'], 'b1-q0');
    const first = P.payload(t);
    P.synced(t, first, { done: [], stars: {} });
    assert.equal(t.dirty, false, 'nothing new');
    const second = P.payload(t);
    P.recordRight(t, 8, 2, ['b1-q0', 'b1-q1', 'b1-q2'], 'b1-q2');
    P.synced(t, second, { done: [], stars: {} });
    assert.equal(t.dirty, true, 'answered while saving');
});

test('the store survives a reload and ignores rubbish', () => {
    const m = memory();
    const s = P.empty();
    P.recordRight(s, 7, 2, ['b1-q0'], 'b1-q0');
    P.save(m, s);
    assert.deepEqual(P.load(m).done, [7]);
    m.setItem(P.KEY, '{broken');
    assert.deepEqual(P.load(m), P.empty());
});

test('attempt ids are UUIDs even without randomUUID', () => {
    const id = P.newAttemptId({ getRandomValues: (b) => b.fill(255) });
    assert.match(id, /^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/);
});

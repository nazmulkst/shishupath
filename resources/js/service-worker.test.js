import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

// The worker is a plain script (not a module): run it in a sandbox with the
// SHELL line OfflineController puts above it, and no `self`, so no listeners.
const source = readFileSync(new URL('./service-worker.js', import.meta.url), 'utf8');
const sandbox = {};
vm.runInNewContext(
    `const SHELL = { version: 'v1', offline: '/offline', assets: [] };\n${source}\nthis.api = { kind, parseRange };`,
    sandbox,
);
const { kind, parseRange } = sandbox.api;
const origin = 'https://example.test';
const at = (path) => new URL(path, origin);

test('pages are handled, the admin panel and other websites never', () => {
    assert.equal(kind(at('/class-4/math/multiplication'), origin, 'navigate', 'GET'), 'page');
    assert.equal(kind(at('/parent'), origin, 'navigate', 'GET'), 'page');
    assert.equal(kind(at('/class-4/math/multiplication/quiz'), origin, 'navigate', 'POST'), 'post');
    assert.equal(kind(at('/admin'), origin, 'navigate', 'GET'), null);
    assert.equal(kind(at('/admin/lessons'), origin, 'navigate', 'POST'), null);
    assert.equal(kind(at('/livewire/update'), origin, 'cors', 'POST'), null);
    assert.equal(kind(new URL('https://elsewhere.test/'), origin, 'navigate', 'GET'), null);
    assert.equal(kind(at('/administer'), origin, 'navigate', 'GET'), 'page');
});

test('files: built assets, icons and audio; other requests pass through', () => {
    assert.equal(kind(at('/build/assets/app-1.css'), origin, 'no-cors', 'GET'), 'asset');
    assert.equal(kind(at('/icons/baghu-192.png'), origin, 'no-cors', 'GET'), 'asset');
    assert.equal(kind(at(`/audio/${'a'.repeat(64)}.mp3`), origin, 'no-cors', 'GET'), 'audio');
    assert.equal(kind(at('/offline/class-4/math/multiplication'), origin, 'cors', 'GET'), null);
    assert.equal(kind(at('/parent/children/1/progress'), origin, 'cors', 'POST'), null);
});

test('byte ranges the audio player asks for', () => {
    assert.deepEqual({ ...parseRange('bytes=0-', 100) }, { start: 0, end: 99 });
    assert.deepEqual({ ...parseRange('bytes=10-19', 100) }, { start: 10, end: 19 });
    assert.deepEqual({ ...parseRange('bytes=90-500', 100) }, { start: 90, end: 99 });
    assert.deepEqual({ ...parseRange('bytes=-30', 100) }, { start: 70, end: 99 });
    assert.deepEqual({ ...parseRange('bytes=-300', 100) }, { start: 0, end: 99 });
    assert.equal(parseRange('bytes=100-', 100), null);
    assert.equal(parseRange('bytes=20-10', 100), null);
    assert.equal(parseRange('bytes=-', 100), null);
    assert.equal(parseRange('bytes=0-1,5-9', 100), null);
    assert.equal(parseRange('items=0-1', 100), null);
    assert.equal(parseRange(null, 100), null);
});

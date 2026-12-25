import { test } from 'node:test';
import assert from 'node:assert/strict';
import * as L from './offline-list.js';

const memory = (initial = {}) => {
    const data = new Map(Object.entries(initial));
    return { getItem: (k) => data.get(k) ?? null, setItem: (k, v) => data.set(k, v) };
};

test('a chapter needs its pages, audio and files, each once', () => {
    const list = { pages: ['/', '/class-4/math'], audio: ['/audio/a.mp3', '/audio/a.mp3'], assets: ['/build/assets/app.css'] };
    assert.deepEqual(L.wanted(list), ['/', '/class-4/math', '/audio/a.mp3', '/build/assets/app.css']);
    assert.deepEqual(L.wanted({}), []);
});

test('refreshing adds new lessons, drops removed ones, keeps old built files', () => {
    const change = L.plan(
        ['/c', '/c/new', '/build/assets/app-2.css'],
        ['/c', '/c/gone', '/audio/old.mp3', '/build/assets/app-1.css'],
    );
    assert.deepEqual(change.add, ['/c/new', '/build/assets/app-2.css']);
    assert.deepEqual(change.remove, ['/c/gone', '/audio/old.mp3']);
});

test('the list of saved chapters survives bad data', () => {
    assert.deepEqual(L.readIndex(memory()), {});
    assert.deepEqual(L.readIndex(memory({ [L.KEY]: 'not json' })), {});
    assert.deepEqual(L.readIndex(memory({ [L.KEY]: '[1,2]' })), {});

    const storage = memory();
    L.writeIndex(storage, { 'chapter:/c': { title: 'গুণ', url: '/c' } });
    assert.deepEqual(L.readIndex(storage), { 'chapter:/c': { title: 'গুণ', url: '/c' } });
});

test('only chapters whose cache exists are listed', () => {
    const index = {
        'chapter:/a': { title: 'ক', url: '/a' },
        'chapter:/b': { title: 'খ', url: '/b' },
        'chapter:/bad': { title: 'গ' },
    };
    assert.deepEqual(L.savedChapters(index, ['shell-1', 'chapter:/b', 'chapter:/bad', 'chapter:/missing']), [{ title: 'খ', url: '/b' }]);
    assert.equal(L.cacheName('/class-4/math/x'), 'chapter:/class-4/math/x');
});

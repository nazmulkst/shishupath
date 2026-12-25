// Installing on the phone and saved chapters. Registers the service worker
// (resources/js/service-worker.js), and on a chapter page keeps or removes
// the chapter. Without this script, or on an old browser, pages work the
// same; only nothing is kept for use without internet.
import * as L from './offline-list.js';

const supported = 'serviceWorker' in navigator && 'caches' in window;
const worker = document.body.dataset.worker;

if (supported && worker) {
    navigator.serviceWorker.register(worker, { scope: '/' }).catch(() => {});
}

async function fetchList(url) {
    const response = await fetch(url, { headers: { Accept: 'application/json' } });
    if (!response.ok) throw new Error(`list ${response.status}`);
    return response.json();
}

function remember(name, list) {
    const index = L.readIndex(window.localStorage);
    index[name] = { title: list.title, url: list.url };
    L.writeIndex(window.localStorage, index);
}

function forget(name) {
    const index = L.readIndex(window.localStorage);
    delete index[name];
    L.writeIndex(window.localStorage, index);
}

async function setUpChapter(box) {
    const name = L.cacheName(box.dataset.path);
    const show = (state) => {
        for (const el of box.querySelectorAll('[data-state]')) el.hidden = el.dataset.state !== state;
    };

    const save = async () => {
        show('saving');
        try {
            const list = await fetchList(box.dataset.list);
            const cache = await caches.open(name);
            await cache.addAll(L.wanted(list));
            remember(name, list);
            // Asks the browser not to clear it when space runs low. No question is shown.
            navigator.storage?.persist?.().catch(() => {});
            show('saved');
        } catch {
            await caches.delete(name);
            show('failed');
        }
    };
    for (const button of box.querySelectorAll('[data-save]')) button.addEventListener('click', save);

    box.querySelector('[data-remove]').addEventListener('click', async () => {
        await caches.delete(name);
        forget(name);
        show('idle');
    });

    const saved = await caches.has(name);
    show(saved ? 'saved' : 'idle');
    box.hidden = false;

    // Already saved: quietly add new lessons and drop removed ones.
    if (saved && navigator.onLine) {
        try {
            const list = await fetchList(box.dataset.list);
            const cache = await caches.open(name);
            const have = (await cache.keys()).map((request) => new URL(request.url).pathname);
            const change = L.plan(L.wanted(list), have);
            await Promise.all(change.remove.map((url) => cache.delete(url)));
            if (change.add.length > 0) await cache.addAll(change.add);
            remember(name, list);
        } catch {
            // Try again on the next visit.
        }
    }
}

async function showSaved(section) {
    const list = section.querySelector('ul');
    const template = section.querySelector('template');
    const chapters = L.savedChapters(L.readIndex(window.localStorage), await caches.keys());
    for (const chapter of chapters) {
        const item = template.content.cloneNode(true);
        const link = item.querySelector('a');
        link.href = chapter.url;
        link.querySelector('[data-title]').textContent = chapter.title;
        list.append(item);
    }
    section.hidden = chapters.length === 0;
    for (const el of document.querySelectorAll('[data-saved-none]')) el.hidden = chapters.length > 0;
}

const box = document.querySelector('[data-offline-chapter]');
if (box && supported) setUpChapter(box);

for (const section of document.querySelectorAll('[data-saved-chapters]')) {
    if ('caches' in window) showSaved(section);
}

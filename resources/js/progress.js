// Ticks and stars on the phone, and sending them to the child's profile
// once a parent has chosen one on this phone. Without this script lessons
// work the same; only progress isn't kept.
import * as P from './progress-store.js';

const storage = window.localStorage;
let store = P.load(storage);

function xsrf() {
    const match = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
    return match ? decodeURIComponent(match[1]) : '';
}

let sending = null;
async function sync(force = false) {
    if (!store.child || (!store.dirty && !force)) return true;
    if (sending) return sending;
    sending = (async () => {
        const sent = P.payload(store);
        try {
            const response = await fetch(store.child.url, {
                method: 'POST',
                credentials: 'same-origin',
                redirect: 'error',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-XSRF-TOKEN': xsrf() },
                body: JSON.stringify(sent),
            });
            if (response.status === 404) {
                // The profile was deleted: so is its progress.
                store = P.empty();
            } else if (response.ok) {
                store = P.load(storage);
                P.synced(store, sent, await response.json());
            } else {
                return false;
            }
            P.save(storage, store);
            return response.ok;
        } catch {
            // Offline or signed out: try again on the next page.
            return false;
        } finally {
            sending = null;
        }
    })();
    return sending;
}

function show() {
    for (const el of document.querySelectorAll('[data-done-for]')) {
        el.hidden = !store.done.includes(Number(el.dataset.doneFor));
    }
    for (const el of document.querySelectorAll('[data-stars-for]')) {
        el.hidden = (store.stars[el.dataset.starsFor] ?? 0) !== Number(el.dataset.stars);
    }
    const name = document.querySelector('[data-child-name]');
    if (name) {
        name.textContent = store.child?.name ?? '';
        name.hidden = !store.child;
    }
}

function update(change) {
    store = P.load(storage);
    change();
    P.save(storage, store);
    show();
    sync();
}

// A lesson: practice.js says when a question is answered right.
const lesson = document.querySelector('[data-progress-lesson]');
if (lesson) {
    const id = Number(lesson.dataset.lesson);
    const version = Number(lesson.dataset.version);
    const keys = JSON.parse(lesson.dataset.questions);
    document.addEventListener('practice:right', (event) => {
        update(() => P.recordRight(store, id, version, keys, event.detail.key));
    });
}

// A quiz: give the attempt its id before sending, and keep the result.
for (const field of document.querySelectorAll('input[name="attempt"]')) {
    field.form.addEventListener('submit', () => {
        if (field.value === '') field.value = P.newAttemptId(window.crypto);
    });
}
const result = document.querySelector('[data-progress-attempt]');
if (result) {
    update(() => P.recordAttempt(store, { ...JSON.parse(result.dataset.progressAttempt), at: Date.now() }));
}

// The parent's page: choose which child uses this phone.
for (const button of document.querySelectorAll('[data-use-child]')) {
    button.hidden = false;
    button.addEventListener('click', async () => {
        const child = { id: Number(button.dataset.useChild), name: button.dataset.name, url: button.dataset.url };
        store = P.load(storage);
        if (store.child && store.child.id !== child.id) {
            await sync(true);
            store = P.empty(child);
        } else {
            // Guest progress moves to this child.
            store.child = child;
        }
        P.save(storage, store);
        button.disabled = true;
        if (await sync(true)) window.location.reload();
        else button.disabled = false;
    });
}
for (const button of document.querySelectorAll('[data-forget-phone]')) {
    button.addEventListener('click', async () => {
        await sync();
        store = P.empty();
        P.save(storage, store);
        window.location.reload();
    });
}
for (const el of document.querySelectorAll('[data-phone-child]')) {
    el.hidden = store.child?.id !== Number(el.dataset.phoneChild);
}
for (const el of document.querySelectorAll('[data-guest-progress]')) {
    el.hidden = store.child !== null || !P.hasData(store);
}
for (const el of document.querySelectorAll('[data-use-child]')) {
    if (store.child?.id === Number(el.dataset.useChild)) el.hidden = true;
}

show();
sync();

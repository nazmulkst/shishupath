// Progress kept on the phone (localStorage). No DOM here, so Node can test it.
// Shape: { v, child: {id, url} | null, lessons: {id: {version, right[]}},
//          done: [lesson ids], stars: {quiz id: best}, attempts: [unsent] }

export const KEY = 'shishupath-progress';
const MAX_ATTEMPTS = 50;

export function empty(child = null) {
    return { v: 1, child, lessons: {}, done: [], stars: {}, attempts: [], dirty: false };
}

export function load(storage) {
    try {
        const data = JSON.parse(storage.getItem(KEY) ?? 'null');
        if (data && data.v === 1) return { ...empty(), ...data };
    } catch {
        // Unreadable: start again.
    }
    return empty();
}

export function save(storage, store) {
    try {
        storage.setItem(KEY, JSON.stringify(store));
    } catch {
        // Storage full or off: progress just isn't kept.
    }
}

/** A practice question answered right. Returns true when the lesson is now done. */
export function recordRight(store, lesson, version, keys, key) {
    if (!keys.includes(key) || store.done.includes(lesson)) return false;
    let entry = store.lessons[lesson];
    if (!entry || entry.version !== version) entry = store.lessons[lesson] = { version, right: [] };
    if (!entry.right.includes(key)) {
        entry.right.push(key);
        store.dirty = true;
    }
    if (keys.every((k) => entry.right.includes(k))) {
        store.done.push(lesson);
        return true;
    }
    return false;
}

/** A finished quiz, as the server scored it on the page. */
export function recordAttempt(store, attempt) {
    if (store.attempts.some((a) => a.attempt === attempt.attempt)) return;
    store.stars[attempt.lesson] = Math.max(store.stars[attempt.lesson] ?? 0, attempt.stars);
    store.attempts.push({
        attempt: attempt.attempt,
        lesson: attempt.lesson,
        version: attempt.version,
        answers: attempt.answers,
        at: attempt.at,
    });
    store.attempts = store.attempts.slice(-MAX_ATTEMPTS);
    store.dirty = true;
}

export function hasData(store) {
    return store.done.length > 0 || store.attempts.length > 0 || Object.keys(store.lessons).length > 0;
}

/**
 * What the server needs: copies, so later changes don't touch what was sent.
 * A lesson stays here, done or not, until the server has it.
 */
export function payload(store) {
    return {
        lessons: Object.entries(store.lessons)
            .map(([id, entry]) => ({ lesson: Number(id), version: entry.version, right: [...entry.right] })),
        attempts: store.attempts.map((a) => ({ ...a })),
    };
}

/** The server's answer after saving: it knows best from now on. */
export function synced(store, sent, answer) {
    const sentIds = new Set(sent.attempts.map((a) => a.attempt));
    store.attempts = store.attempts.filter((a) => !sentIds.has(a.attempt));
    store.done = [...answer.done];
    for (const id of store.done) delete store.lessons[id];
    const stars = { ...answer.stars };
    // Attempts recorded while saving keep their stars until they are sent too.
    for (const a of store.attempts) stars[a.lesson] = Math.max(stars[a.lesson] ?? 0, store.stars[a.lesson] ?? 0);
    store.stars = stars;
    // Anything that changed while saving goes next time.
    const sentRight = new Map(sent.lessons.map((l) => [l.lesson, `${l.version}:${l.right.length}`]));
    store.dirty = store.attempts.length > 0
        || Object.entries(store.lessons).some(([id, e]) => sentRight.get(Number(id)) !== `${e.version}:${e.right.length}`);
}

/** A random attempt id (UUID v4), made on the phone. */
export function newAttemptId(crypto) {
    if (typeof crypto.randomUUID === 'function') return crypto.randomUUID();
    const b = crypto.getRandomValues(new Uint8Array(16));
    b[6] = (b[6] & 0x0f) | 0x40;
    b[8] = (b[8] & 0x3f) | 0x80;
    const h = [...b].map((x) => x.toString(16).padStart(2, '0')).join('');
    return `${h.slice(0, 8)}-${h.slice(8, 12)}-${h.slice(12, 16)}-${h.slice(16, 20)}-${h.slice(20)}`;
}

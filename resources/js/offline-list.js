// Saved chapters: which files a chapter needs, and the list of chapters this
// phone keeps (titles only, in localStorage). No DOM here, so Node can test it.

export const KEY = 'shishupath-saved';
export const PREFIX = 'chapter:';

/** One cache per chapter, named after its page: chapter:/class-4/math/multiplication */
export function cacheName(path) {
    return PREFIX + path;
}

/** Every file in the list the server sent (OfflineController::chapter). */
export function wanted(list) {
    return [...new Set([...(list.pages ?? []), ...(list.audio ?? []), ...(list.assets ?? [])])];
}

/**
 * What to change in a saved chapter: files to add, and pages or audio that
 * left the chapter. Old CSS and scripts stay, because older saved pages use them.
 */
export function plan(want, have) {
    return {
        add: want.filter((url) => !have.includes(url)),
        remove: have.filter((url) => !want.includes(url) && !url.startsWith('/build/')),
    };
}

/** { cache name: { title, url } } */
export function readIndex(storage) {
    try {
        const data = JSON.parse(storage.getItem(KEY) ?? '{}');
        if (data && typeof data === 'object' && !Array.isArray(data)) return data;
    } catch {
        // Unreadable: start again.
    }
    return {};
}

export function writeIndex(storage, index) {
    try {
        storage.setItem(KEY, JSON.stringify(index));
    } catch {
        // Storage full or off: the chapter is still saved, only unnamed.
    }
}

/** Saved chapters to list, in the order of `names` (the caches that exist). */
export function savedChapters(index, names) {
    return names
        .filter((name) => name.startsWith(PREFIX) && typeof index[name]?.url === 'string')
        .map((name) => ({ title: String(index[name].title ?? ''), url: index[name].url }));
}

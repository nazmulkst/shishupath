// Shishupath service worker. OfflineController serves this file at
// /service-worker with `const SHELL = { version, offline, assets }` above it.
// Not built by Vite: it stays one plain script.
//
// - CSS, scripts and the offline page are kept on install ("shell").
// - Pages of a saved chapter (offline.js keeps them, one cache per chapter)
//   open from the phone when there is no internet, or when the internet is
//   too slow to answer in a few seconds. A visit with internet refreshes them.
// - Any other page without internet shows the offline page.
// - The admin panel is never touched.

const SHELL_CACHE = `shell-${SHELL.version}`;
const CHAPTER_PREFIX = 'chapter:';
const SLOW_MS = 3000;

/** What the worker does with a request: 'page', 'post', 'asset', 'audio' or null (leave it alone). */
function kind(url, origin, mode, method) {
    if (url.origin !== origin) return null;
    if (/^\/(admin|livewire|filament)(\/|$)/.test(url.pathname)) return null;
    if (mode === 'navigate') return method === 'GET' ? 'page' : 'post';
    if (method !== 'GET') return null;
    if (url.pathname.startsWith('/build/') || url.pathname.startsWith('/icons/')) return 'asset';
    if (url.pathname.startsWith('/audio/')) return 'audio';
    return null;
}

/** "bytes=0-99" for a file of `size` bytes: { start, end } (end included), or null if unusable. */
function parseRange(header, size) {
    const match = /^bytes=(\d*)-(\d*)$/.exec(String(header ?? '').trim());
    if (!match || (match[1] === '' && match[2] === '')) return null;
    let start;
    let end;
    if (match[1] === '') {
        // The last N bytes.
        start = Math.max(0, size - Number(match[2]));
        end = size - 1;
    } else {
        start = Number(match[1]);
        end = match[2] === '' ? size - 1 : Math.min(Number(match[2]), size - 1);
    }
    return start <= end && start < size ? { start, end } : null;
}

async function chapterCaches() {
    const names = (await caches.keys()).filter((name) => name.startsWith(CHAPTER_PREFIX));
    return Promise.all(names.map((name) => caches.open(name)));
}

/** The saved chapters holding this page, and the page itself. */
async function findSaved(url) {
    const found = { caches: [], response: null };
    for (const cache of await chapterCaches()) {
        const response = await cache.match(url, { ignoreVary: true });
        if (response) {
            found.caches.push(cache);
            found.response ??= response;
        }
    }
    return found;
}

async function offlinePage() {
    return (await caches.match(SHELL.offline, { ignoreVary: true })) ?? Response.error();
}

async function page(event) {
    const url = event.request.url;
    const saved = await findSaved(url);
    const network = fetch(event.request).then(async (response) => {
        if (saved.caches.length > 0 && response.type === 'basic' && !response.redirected) {
            if (response.ok) {
                await Promise.all(saved.caches.map((cache) => cache.put(url, response.clone())));
            } else if (response.status === 404 || response.status === 410) {
                // Unpublished: stop showing it.
                await Promise.all(saved.caches.map((cache) => cache.delete(url, { ignoreVary: true })));
            }
        }
        return response;
    });

    if (!saved.response) return network.catch(offlinePage);

    event.waitUntil(network.catch(() => {}));
    const slow = new Promise((resolve) => setTimeout(() => resolve(saved.response), SLOW_MS));
    return Promise.race([network.catch(() => saved.response), slow]);
}

async function asset(request) {
    return (await caches.match(request, { ignoreVary: true })) ?? fetch(request);
}

/** Audio from a saved chapter. The player asks for byte ranges. */
async function audio(request) {
    const saved = await caches.match(request.url, { ignoreVary: true });
    if (!saved) return fetch(request);
    const header = request.headers.get('Range');
    if (!header) return saved;

    const body = await saved.blob();
    const range = parseRange(header, body.size);
    if (!range) {
        return new Response(null, { status: 416, headers: { 'Content-Range': `bytes */${body.size}` } });
    }
    return new Response(body.slice(range.start, range.end + 1), {
        status: 206,
        headers: {
            'Content-Type': saved.headers.get('Content-Type') ?? 'audio/mpeg',
            'Content-Range': `bytes ${range.start}-${range.end}/${body.size}`,
            'Content-Length': String(range.end - range.start + 1),
            'Accept-Ranges': 'bytes',
        },
    });
}

if (typeof self !== 'undefined' && typeof self.addEventListener === 'function') {
    self.addEventListener('install', (event) => {
        event.waitUntil(
            caches
                .open(SHELL_CACHE)
                .then((cache) => cache.addAll([SHELL.offline, ...SHELL.assets]))
                .then(() => self.skipWaiting()),
        );
    });

    self.addEventListener('activate', (event) => {
        event.waitUntil(
            (async () => {
                for (const name of await caches.keys()) {
                    if (name.startsWith('shell-') && name !== SHELL_CACHE) await caches.delete(name);
                }
                // A saved page refreshed after this deploy uses the new files.
                const shell = await caches.open(SHELL_CACHE);
                for (const cache of await chapterCaches()) {
                    for (const url of SHELL.assets) {
                        if (!(await cache.match(url))) {
                            const response = await shell.match(url);
                            if (response) await cache.put(url, response);
                        }
                    }
                }
                await self.clients.claim();
            })(),
        );
    });

    self.addEventListener('fetch', (event) => {
        const request = event.request;
        const type = kind(new URL(request.url), self.location.origin, request.mode, request.method);
        if (type === 'page') event.respondWith(page(event));
        else if (type === 'post') event.respondWith(fetch(request).catch(offlinePage));
        else if (type === 'asset') event.respondWith(asset(request));
        else if (type === 'audio') event.respondWith(audio(request));
    });
}

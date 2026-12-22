const BASE_PATH = new URL('.', self.registration.scope).pathname.replace(/\/$/, '');
const withBase = (path) => `${BASE_PATH}${path}`;

const CACHE_NAME = 'vokalearn-static-v5';
const OFFLINE_URL = withBase('/offline.html');
const SHELL_URLS = [
    OFFLINE_URL,
    withBase('/manifest.webmanifest'),
    withBase('/icons/icon.svg'),
    withBase('/icons/icon-192.png'),
    withBase('/images/vokalearn-logo.png'),
];
const STATIC_PREFIXES = [
    withBase('/build/'),
    withBase('/icons/'),
    withBase('/images/'),
    withBase('/manifest.webmanifest'),
    OFFLINE_URL,
];

function isStaticAsset(urlString) {
    try {
        const url = new URL(urlString);
        if (url.origin !== self.location.origin) {
            return false;
        }
        return STATIC_PREFIXES.some((prefix) => url.pathname.startsWith(prefix));
    } catch {
        return false;
    }
}

function isImmutableBuildAsset(urlString) {
    try {
        const url = new URL(urlString);
        return url.origin === self.location.origin && url.pathname.startsWith(withBase('/build/assets/'));
    } catch {
        return false;
    }
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) =>
            Promise.allSettled(SHELL_URLS.map((url) => cache.add(url)))
        )
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE_NAME).map((k) => caches.delete(k)))
        )
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;

    // Navigation requests: always network-first, fall back to offline page if disconnected.
    if (event.request.mode === 'navigate') {
        event.respondWith(
            fetch(event.request).catch(() => caches.match(OFFLINE_URL))
        );
        return;
    }

    // Never cache authenticated API/HTML responses; only cache static assets.
    if (!isStaticAsset(event.request.url)) {
        return;
    }

    // Content-hashed Vite build assets are immutable: serve cache-first.
    if (isImmutableBuildAsset(event.request.url)) {
        event.respondWith(
            caches.match(event.request).then((cached) => {
                if (cached) {
                    return cached;
                }
                return fetch(event.request).then((response) => {
                    if (response && response.status === 200) {
                        const copy = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copy)).catch(() => {});
                    }
                    return response;
                });
            })
        );
        return;
    }

    event.respondWith(
        caches.match(event.request).then((cached) => {
            const networkFetch = fetch(event.request)
                .then((response) => {
                    if (response && response.status === 200) {
                        const copy = response.clone();
                        caches.open(CACHE_NAME).then((cache) => cache.put(event.request, copy)).catch(() => {});
                    }
                    return response;
                })
                .catch(() => cached || Response.error());

            return cached || networkFetch;
        })
    );
});

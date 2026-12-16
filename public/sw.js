const CACHE_NAME = 'vokalearn-static-v3';
const OFFLINE_URL = '/offline.html';
const SHELL_URLS = [OFFLINE_URL, '/manifest.webmanifest', '/icons/icon.svg', '/icons/icon-192.png'];
const STATIC_PREFIXES = ['/build/', '/icons/', '/manifest.webmanifest', OFFLINE_URL];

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

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll(SHELL_URLS)).catch(() => {})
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

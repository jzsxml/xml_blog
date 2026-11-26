/**
 * 轻量 Service Worker：仅缓存同源 /build/ 静态资源，加快工具页二次打开；不缓存 HTML/API。
 * 更新此文件时请递增 CACHE_VERSION，旧缓存会在 activate 时清理。
 */
const CACHE_VERSION = 'build-assets-v1';
const CACHE_NAME = `apixml-${CACHE_VERSION}`;

self.addEventListener('install', (event) => {
    event.waitUntil(self.skipWaiting());
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((key) => key.startsWith('apixml-') && key !== CACHE_NAME).map((key) => caches.delete(key)),
        )).then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (url.origin !== self.location.origin || ! url.pathname.startsWith('/build/')) {
        return;
    }

    event.respondWith(
        caches.open(CACHE_NAME).then(async (cache) => {
            const cached = await cache.match(request);

            const network = fetch(request).then((response) => {
                if (response.ok) {
                    cache.put(request, response.clone());
                }

                return response;
            });

            return cached ?? network;
        }),
    );
});
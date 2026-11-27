/* MAPMV School ERP — basic offline shell */
const CACHE = 'mapmv-erp-v1';
const SHELL = ['./offline.html'];

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE).then((cache) => cache.addAll(SHELL)).then(() => self.skipWaiting()),
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(keys.filter((k) => k !== CACHE).map((k) => caches.delete(k))),
        ).then(() => self.clients.claim()),
    );
});

self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') {
        return;
    }

    const url = new URL(event.request.url);

    if (url.pathname.endsWith('/offline.html')) {
        event.respondWith(caches.match(event.request));
        return;
    }

    event.respondWith(
        fetch(event.request)
            .then((response) => response)
            .catch(() => {
                if (event.request.mode === 'navigate') {
                    return caches.match('./offline.html') || caches.match('/offline.html');
                }
                return new Response('', { status: 503, statusText: 'Offline' });
            }),
    );
});
/* Case Diary service worker: offline page, static asset cache, push notifications. */
const VERSION = 'cd-v1';
const SCOPE = self.registration.scope;
const OFFLINE_URL = new URL('offline', SCOPE).toString();
const PRECACHE = [OFFLINE_URL, new URL('icons/icon-192.png', SCOPE).toString(), new URL('fonts/TiroBangla-Regular.ttf', SCOPE).toString()];

self.addEventListener('install', (event) => {
    event.waitUntil(caches.open(VERSION).then((c) => c.addAll(PRECACHE)).then(() => self.skipWaiting()));
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(keys.filter((k) => k !== VERSION).map((k) => caches.delete(k)))).then(() => self.clients.claim())
    );
});

self.addEventListener('fetch', (event) => {
    const req = event.request;
    if (req.method !== 'GET') return;
    const url = new URL(req.url);
    if (url.origin !== self.location.origin) return;

    // Pages: always fresh from the network, offline page when there is no connection.
    if (req.mode === 'navigate') {
        event.respondWith(fetch(req).catch(() => caches.match(OFFLINE_URL)));
        return;
    }
    // Built assets, fonts and icons never change under the same name: cache first.
    if (/\/(build|fonts|icons)\//.test(url.pathname)) {
        event.respondWith(
            caches.match(req).then(
                (hit) =>
                    hit ||
                    fetch(req).then((res) => {
                        if (res.ok) {
                            const copy = res.clone();
                            caches.open(VERSION).then((c) => c.put(req, copy));
                        }
                        return res;
                    })
            )
        );
    }
});

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { title: 'Case Diary', body: event.data ? event.data.text() : '' };
    }
    event.waitUntil(
        self.registration.showNotification(data.title || 'Case Diary', {
            body: data.body || '',
            icon: new URL('icons/icon-192.png', SCOPE).toString(),
            badge: new URL('icons/icon-192.png', SCOPE).toString(),
            data: { url: data.url || new URL('dashboard', SCOPE).toString() },
            lang: 'bn',
        })
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const target = event.notification.data && event.notification.data.url;
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((list) => {
            for (const c of list) {
                if (c.url === target && 'focus' in c) return c.focus();
            }
            return self.clients.openWindow(target);
        })
    );
});

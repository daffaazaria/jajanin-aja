const CACHE_VERSION = 'v2';
const STATIC_CACHE = 'jajanin-static-' + CACHE_VERSION;
const PAGES_CACHE = 'jajanin-pages-' + CACHE_VERSION;

// Assets to pre-cache on install (Vite build outputs).
// These are network-first at runtime but cached for offline fallback.
const OFFLINE_FALLBACK = '/offline';

// ── Install ──────────────────────────────────────────────────────────────────
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(STATIC_CACHE).then((cache) =>
            cache.addAll([OFFLINE_FALLBACK]).catch(() => {
                // Offline page may not exist yet in development, ignore.
            })
        ).then(() => self.skipWaiting())
    );
});

// ── Activate — clean up old caches ───────────────────────────────────────────
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) =>
            Promise.all(
                keys
                    .filter((k) => k !== STATIC_CACHE && k !== PAGES_CACHE)
                    .map((k) => caches.delete(k))
            )
        ).then(() => self.clients.claim())
    );
});

// ── Fetch — network-first with offline fallback ───────────────────────────────
self.addEventListener('fetch', (event) => {
    const { request } = event;

    // Skip non-GET and non-http(s) requests.
    if (request.method !== 'GET') return;
    if (!request.url.startsWith('http')) return;

    const url = new URL(request.url);

    // For same-origin navigation requests: network-first, cache page, offline fallback.
    if (request.mode === 'navigate' && url.origin === self.location.origin) {
        event.respondWith(
            fetch(request)
                .then((response) => {
                    if (response.ok) {
                        const clone = response.clone();
                        caches.open(PAGES_CACHE).then((cache) => cache.put(request, clone));
                    }
                    return response;
                })
                .catch(async () => {
                    const cached = await caches.match(request);
                    if (cached) return cached;
                    const offline = await caches.match(OFFLINE_FALLBACK);
                    return offline ?? new Response('Kamu sedang offline.', { status: 503 });
                })
        );
        return;
    }

    // For Vite-built assets (hashed filenames): cache-first.
    if (url.origin === self.location.origin && url.pathname.startsWith('/build/')) {
        event.respondWith(
            caches.match(request).then((cached) => {
                if (cached) return cached;
                return fetch(request).then((response) => {
                    if (response.ok) {
                        const clone = response.clone();
                        caches.open(STATIC_CACHE).then((cache) => cache.put(request, clone));
                    }
                    return response;
                });
            })
        );
        return;
    }

    // All other GET: network-first, silent fallback to cache.
    event.respondWith(
        fetch(request).catch(() => caches.match(request))
    );
});

// ── Push notifications ────────────────────────────────────────────────────────
self.addEventListener('push', (event) => {
    const data = event.data?.json() ?? {};
    event.waitUntil(
        self.registration.showNotification(data.title ?? 'Jajanin Aja', {
            body: data.body ?? 'Ada notifikasi baru.',
            icon: '/icon.svg',
            badge: '/icon.svg',
            data: { url: data.url ?? '/' },
            vibrate: [100, 50, 100],
        })
    );
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = event.notification.data?.url ?? '/';
    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((windowClients) => {
            // Focus existing window if already open on the target URL.
            for (const client of windowClients) {
                if (client.url === url && 'focus' in client) {
                    return client.focus();
                }
            }
            return clients.openWindow(url);
        })
    );
});

// ── skipWaiting message — triggered by app to update SW immediately ───────────
self.addEventListener('message', (event) => {
    if (event.data?.type === 'SKIP_WAITING') {
        self.skipWaiting();
    }
});

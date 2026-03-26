const CACHE_NAME = 'hzi-erp-v5';
const ASSETS = [
    '/ERP_V2/',
    '/ERP_V2/dashboard',
    '/ERP_V2/client/dashboard',
    '/ERP_V2/public/assets/vendor/bootstrap/css/bootstrap.min.css',
    '/ERP_V2/public/assets/vendor/bootstrap-icons/bootstrap-icons.css',
    '/ERP_V2/public/assets/css/style.css',
    '/ERP_V2/public/assets/icons/icon-192x192.png',
    'https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700;800;900&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap'
];

// Install: Cache core assets
self.addEventListener('install', (event) => {
    self.skipWaiting();
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(ASSETS).catch(err => console.log('[SW] Cache Add Error:', err));
        })
    );
});

// Activate: Purge old caches
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => {
            return Promise.all(
                keys
                    .filter(key => key !== CACHE_NAME)
                    .map(key => caches.delete(key))
            );
        }).then(() => self.clients.claim())
    );
});

// Fetch: Network-first for all requests to ensure app updates automatically
self.addEventListener('fetch', (event) => {
    const { request } = event;
    if (request.method !== 'GET') return;
    if (!request.url.startsWith('http')) return;

    event.respondWith(
        (async () => {
            try {
                // Try fetching from the network first
                const networkResponse = await fetch(request);
                if (networkResponse && networkResponse.status === 200) {
                    const cache = await caches.open(CACHE_NAME);
                    cache.put(request, networkResponse.clone());
                }
                return networkResponse;
            } catch (err) {
                // Check cache if network fails (offline mode)
                const cachedResponse = await caches.match(request);
                if (cachedResponse) return cachedResponse;

                // Fallback to home page if navigation fails and not in cache
                if (request.mode === 'navigate') {
                    return caches.match('/ERP_V2/');
                }
                console.log('[SW] Fetch failed:', err);
            }
        })()
    );
});

// ─── PUSH NOTIFICATIONS ────────────────────────────────────────────────────

self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { title: 'Homzinterio ERP', body: event.data ? event.data.text() : 'New notification' };
    }

    const title = data.title || 'Homzinterio ERP';
    const options = {
        body: data.body || 'You have a new notification.',
        icon: data.icon || '/ERP_V2/public/assets/icons/icon-192x192.png',
        badge: data.badge || '/ERP_V2/public/assets/icons/icon-192x192.png',
        tag: data.tag || 'hzi-notification',
        renotify: true,
        vibrate: [200, 100, 200],
        data: {
            url: data.url || '/ERP_V2/dashboard',
        },
        actions: [
            { action: 'open', title: 'Open App' },
            { action: 'dismiss', title: 'Dismiss' },
        ]
    };

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

// Handle notification click
self.addEventListener('notificationclick', (event) => {
    event.notification.close();

    if (event.action === 'dismiss') return;

    const targetUrl = (event.notification.data && event.notification.data.url)
        ? event.notification.data.url
        : '/ERP_V2/dashboard';

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
            // Focus existing window if open
            for (const client of clientList) {
                if (client.url.includes('/ERP_V2/') && 'focus' in client) {
                    client.navigate(targetUrl);
                    return client.focus();
                }
            }
            // Open new window
            if (clients.openWindow) {
                return clients.openWindow(targetUrl);
            }
        })
    );
});

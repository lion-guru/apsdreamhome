const CACHE_NAME = 'apsdreamhome-v8';

// S806: derive the app base from the service worker's own registration scope.
// The old hardcoded '/apsdreamhome/' prefix worked on the XAMPP subfolder by
// coincidence but 404'd for icons, badges, cached assets and notification
// clicks on a root-level production domain. Scope is '/apsdreamhome/' in dev
// and '/' in production, so both installs use one file.
const APP_BASE = new URL(self.registration.scope).pathname.replace(/\/$/, '');
const APP_HOME = (APP_BASE || '') + '/';

// Web-Push handlers. Subscriptions are stored via /api/push/subscribe;
// delivery (VAPID sender) is pending server keys — until then pushes
// simply have no sender, and these handlers stay inert but valid.
self.addEventListener('push', (event) => {
    let data = {};
    try {
        data = event.data ? event.data.json() : {};
    } catch (e) {
        data = { title: event.data ? event.data.text() : '' };
    }
    const title = data.title || 'APS Dream Home';
    const options = {
        body: data.body || '',
        icon: APP_BASE + '/assets/images/logo-192.png',
        badge: APP_BASE + '/assets/images/logo-192.png',
        data: { url: data.url || APP_HOME },
        tag: data.tag || 'aps-general',
    };
    event.waitUntil(self.registration.showNotification(title, options));
});

self.addEventListener('notificationclick', (event) => {
    event.notification.close();
    const url = (event.notification.data && event.notification.data.url) || APP_HOME;
    event.waitUntil(
        self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clients) => {
            for (const c of clients) {
                if (c.url === url || c.url.startsWith(url)) {
                    return c.focus();
                }
            }
            return self.clients.openWindow(url);
        })
    );
});

const STATIC_ASSETS = [
    APP_BASE + '/assets/css/bootstrap.min.css',
    APP_BASE + '/assets/js/bootstrap.bundle.min.js',
    APP_BASE + '/assets/fonts/fontawesome/css/all.min.css'
];

// Install event - cache static assets
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(STATIC_ASSETS);
        })
    );
    self.skipWaiting();
});

// Activate event - clean old caches
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames
                    .filter((name) => name !== CACHE_NAME)
                    .map((name) => caches.delete(name))
            );
        })
    );
    self.clients.claim();
});

// Fetch event — cache ONLY static assets. Documents and API responses
// always go to network: caching them serves stale HTML/JSON (and stale
// CSP headers), which silently undeploys server-side fixes for visitors.
self.addEventListener('fetch', (event) => {
    if (event.request.method !== 'GET') return;

    let isStatic = false;
    try {
        const url = new URL(event.request.url);
        isStatic = /\.(css|js|png|jpe?g|gif|svg|webp|ico|woff2?|ttf|eot|otf)$/i.test(url.pathname)
            || STATIC_ASSETS.indexOf(url.pathname) !== -1;
    } catch (e) {
        return;
    }
    if (!isStatic) return;

    event.respondWith(
        caches.match(event.request).then((cachedResponse) => {
            if (cachedResponse) {
                // Return cached version, but also update cache in background
                event.waitUntil(
                    fetch(event.request, { cache: 'reload' }).then((networkResponse) => {
                        if (networkResponse && networkResponse.status === 200) {
                            caches.open(CACHE_NAME).then((cache) => {
                                cache.put(event.request, networkResponse.clone());
                            });
                        }
                    })
                );
                return cachedResponse;
            }

            // Not in cache - fetch from network
            return fetch(event.request, { cache: 'reload' }).then((networkResponse) => {
                if (networkResponse && networkResponse.status === 200) {
                    const responseClone = networkResponse.clone();
                    caches.open(CACHE_NAME).then((cache) => {
                        cache.put(event.request, responseClone);
                    });
                }
                return networkResponse;
            }).catch(() => {
                // Offline fallback
                if (event.request.destination === 'document') {
                    return caches.match(APP_HOME);
                }
            });
        })
    );
});

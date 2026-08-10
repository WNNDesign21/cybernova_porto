const CACHE_NAME = 'mitrasubur-cache-v2';
const ASSETS_TO_CACHE = [
    '/js/lucide.min.js',
    '/js/apexcharts.min.js',
    '/css/premium.css',
    '/MitraSuburbg.png',
    '/favicon.ico',
];

// Install Event
self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => {
            return cache.addAll(ASSETS_TO_CACHE);
        }).catch((err) => {
            console.warn('Pre-cache warning:', err);
        })
    );
    self.skipWaiting();
});

// Activate Event
self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((cacheNames) => {
            return Promise.all(
                cacheNames.map((cache) => {
                    if (cache !== CACHE_NAME) {
                        return caches.delete(cache);
                    }
                })
            );
        })
    );
    self.clients.claim();
});

// Fetch Event (Stale-While-Revalidate pattern for static assets only)
self.addEventListener('fetch', (event) => {
    // Only handle GET requests and local routes
    if (event.request.method !== 'GET' || !event.request.url.startsWith(self.location.origin)) {
        return;
    }

    // Bypass caching completely for:
    // 1. Livewire dynamic paths
    // 2. Auth routes (/login, /logout)
    // 3. Any page/navigation request or HTML document request
    const url = event.request.url;
    if (
        url.includes('/livewire/') || 
        url.includes('/logout') || 
        url.includes('/login') ||
        event.request.mode === 'navigate' ||
        (event.request.headers.get('accept') && event.request.headers.get('accept').includes('text/html'))
    ) {
        return;
    }

    event.respondWith(
        caches.match(event.request).then((cachedResponse) => {
            if (cachedResponse) {
                // Stale-While-Revalidate: serve cached file, update cache in background
                fetch(event.request).then((networkResponse) => {
                    if (networkResponse.status === 200) {
                        caches.open(CACHE_NAME).then((cache) => cache.put(event.request, networkResponse));
                    }
                }).catch(() => {});
                return cachedResponse;
            }

            return fetch(event.request).then((response) => {
                if (!response || response.status !== 200 || response.type !== 'basic') {
                    return response;
                }

                // Dynamically cache static assets
                if (
                    url.includes('/css/') ||
                    url.includes('/js/') ||
                    url.match(/\.(png|jpg|jpeg|gif|ico|svg|webp|woff2?)$/)
                ) {
                    const responseClone = response.clone();
                    caches.open(CACHE_NAME).then((cache) => {
                        cache.put(event.request, responseClone);
                    });
                }
                return response;
            }).catch(() => {
                // Fallback ke network response agar tidak crash TypeError
                return fetch(event.request);
            });
        })
    );
});

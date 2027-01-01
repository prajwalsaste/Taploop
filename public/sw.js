'use strict';

const CACHE_VERSION = 'taploop-static-v2';

const PRECACHE_ASSETS = [
    '/offline.html',
    '/pwa/icon-192.png',
    '/pwa/icon-512.png',
    '/pwa/icon-maskable-192.png',
    '/pwa/icon-maskable-512.png',
    '/pwa/apple-touch-icon.png',
    '/pwa/icon.svg',
    '/pwa/maskable-icon.svg',
];

const SENSITIVE_PREFIXES = [
    '/wallet',
    '/customer',
    '/staff',
    '/admin',
    '/app',
    '/login',
    '/logout',
    '/register',
    '/join',
    '/notifications',
    '/webhooks',
    '/email',
    '/sanctum',
    '/t/',
    '/manifest.webmanifest',
    '/.well-known/',
];

function isSensitiveOrDynamicPath(pathname, search) {
    for (const prefix of SENSITIVE_PREFIXES) {
        if (pathname === prefix || pathname.startsWith(prefix)) {
            return true;
        }
    }

    if (/\/(loyalty|otp|menu-event|feedback|hotel)(\/|$)/i.test(pathname)) {
        return true;
    }

    if (search && /token=|code=|stay|otp/i.test(search)) {
        return true;
    }

    return false;
}

function isCacheableStaticAsset(url) {
    if (url.origin !== self.location.origin) {
        return false;
    }

    if (url.pathname.startsWith('/build/assets/')) {
        return true;
    }

    if (url.pathname.startsWith('/pwa/')) {
        return true;
    }

    return url.pathname === '/favicon.ico' || url.pathname === '/offline.html';
}

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches
            .open(CACHE_VERSION)
            .then((cache) => cache.addAll(PRECACHE_ASSETS))
            .then(() => self.skipWaiting())
    );
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches
            .keys()
            .then((keys) =>
                Promise.all(
                    keys
                        .filter((key) => key !== CACHE_VERSION)
                        .map((key) => caches.delete(key))
                )
            )
            .then(() => self.clients.claim())
    );
});

self.addEventListener('message', (event) => {
    if (event.data && event.data.type === 'CLEAR_CACHES') {
        event.waitUntil(
            caches.keys().then((keys) => Promise.all(keys.map((key) => caches.delete(key))))
        );
    }
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    // Never intercept non-GET requests (OTP, login, stamps, feedback, consent).
    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    // Strictly leave cross-origin requests and API JSON calls untouched.
    if (url.origin !== self.location.origin) {
        return;
    }

    const accept = request.headers.get('Accept') || '';
    if (accept.includes('application/json') && request.mode !== 'navigate') {
        return;
    }

    // Never cache private loyalty cards, customer info, OTP, staff, admin, or dynamic business APIs.
    if (isSensitiveOrDynamicPath(url.pathname, url.search) && request.mode !== 'navigate') {
        return;
    }

    // HTML documents are strictly network-only so CSRF tokens, customer sessions, and loyalty cards
    // are NEVER stored in a shared offline cache. Fallback only renders static /offline.html.
    if (request.mode === 'navigate') {
        event.respondWith(
            fetch(request).catch(() => caches.match('/offline.html'))
        );
        return;
    }

    // Only static build assets (/build/assets/*) and PWA assets (/pwa/*) are cached.
    if (!isCacheableStaticAsset(url)) {
        return;
    }

    event.respondWith(
        caches.open(CACHE_VERSION).then((cache) =>
            cache.match(request).then((cached) => {
                if (cached) {
                    return cached;
                }
                return fetch(request).then((networkResponse) => {
                    if (
                        networkResponse &&
                        networkResponse.status === 200 &&
                        networkResponse.type === 'basic' &&
                        !networkResponse.headers.get('Set-Cookie')
                    ) {
                        cache.put(request, networkResponse.clone());
                    }
                    return networkResponse;
                });
            })
        )
    );
});

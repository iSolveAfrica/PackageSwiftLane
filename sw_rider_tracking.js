/*
 * Swiftlane rider tracking service worker.
 * Network-first for everything (tracking data must be fresh); static assets
 * fall back to cache when offline so the installed PWA shell still opens.
 */
var CACHE = 'rt-shell-v1';

self.addEventListener('install', function (e) {
    self.skipWaiting();
});

self.addEventListener('activate', function (e) {
    e.waitUntil(
        caches.keys().then(function (keys) {
            return Promise.all(keys.filter(function (k) { return k !== CACHE; }).map(function (k) { return caches.delete(k); }));
        }).then(function () { return self.clients.claim(); })
    );
});

self.addEventListener('fetch', function (e) {
    var req = e.request;
    if (req.method !== 'GET') return; // never cache POSTs (GPS beacons, assignments)
    var url = new URL(req.url);
    if (url.pathname.indexOf('/ajax/') !== -1) return; // live data: network only

    e.respondWith(
        fetch(req).then(function (res) {
            // Cache successful static responses for offline shell.
            if (res.ok && (url.pathname.indexOf('/assets/') !== -1 || url.hostname !== location.hostname)) {
                var copy = res.clone();
                caches.open(CACHE).then(function (c) { c.put(req, copy); }).catch(function () {});
            }
            return res;
        }).catch(function () {
            return caches.match(req);
        })
    );
});

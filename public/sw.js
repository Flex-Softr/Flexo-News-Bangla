/* Web Push service worker. Scope: whole site. Shows the notification and opens the story on tap. */
self.addEventListener('install', function () { self.skipWaiting(); });
self.addEventListener('activate', function (e) { e.waitUntil(self.clients.claim()); });

self.addEventListener('push', function (event) {
    var d = {};
    try { d = event.data ? event.data.json() : {}; } catch (e) { d = { title: 'নতুন খবর', body: event.data ? event.data.text() : '' }; }
    var opts = {
        body: d.body || '',
        icon: '/favicon.ico',
        image: d.image || undefined,
        tag: d.tag || undefined,
        data: { url: d.url || '/' }
    };
    event.waitUntil(self.registration.showNotification(d.title || 'নতুন খবর', opts));
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    var url = (event.notification.data && event.notification.data.url) || '/';
    event.waitUntil(self.clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (list) {
        for (var i = 0; i < list.length; i++) {
            if (list[i].url === url && 'focus' in list[i]) { return list[i].focus(); }
        }
        return self.clients.openWindow(url);
    }));
});

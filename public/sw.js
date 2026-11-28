function normalizeTargetUrl(rawUrl) {
    let u = (rawUrl || '/').trim();
    if (!u || u === '#') u = '/';
    if (/^www\./i.test(u)) {
        u = 'https://' + u;
    } else if (!/^https?:\/\//i.test(u) && !u.startsWith('/')) {
        u = '/' + u;
    }
    try {
        return new URL(u, self.location.origin).href;
    } catch (e) {
        return self.location.origin + '/';
    }
}

self.addEventListener('push', function (event) {
    let data = {
        title: 'Pembaruan Platform',
        body: 'Ada informasi terbaru untuk Anda.',
        icon: '/favicon.ico',
        url: '/',
    };

    if (event.data) {
        try {
            const parsed = event.data.json();
            data = Object.assign({}, data, parsed);
        } catch (e) {
            data.body = event.data.text();
        }
    }

    const resolvedUrl = normalizeTargetUrl(data.url || '/');

    const options = {
        body: data.body,
        icon: data.icon || undefined,
        badge: data.icon || undefined,
        data: {
            url: resolvedUrl,
        },
        requireInteraction: false,
    };

    event.waitUntil(
        self.registration.showNotification(data.title, options)
    );
});

self.addEventListener('notificationclick', function (event) {
    event.notification.close();
    const rawUrl = (event.notification.data && event.notification.data.url) || '/';
    const resolvedUrl = normalizeTargetUrl(rawUrl);
    const parsedTarget = new URL(resolvedUrl);
    const isSameOrigin = parsedTarget.origin === self.location.origin;

    event.waitUntil(
        clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function (clientList) {
            if (isSameOrigin) {
                for (let i = 0; i < clientList.length; i++) {
                    const client = clientList[i];
                    if (client.url === resolvedUrl && 'focus' in client) {
                        return client.focus();
                    }
                }
                for (let i = 0; i < clientList.length; i++) {
                    const client = clientList[i];
                    try {
                        const cOrigin = new URL(client.url).origin;
                        if (cOrigin === self.location.origin && 'navigate' in client) {
                            return client.navigate(resolvedUrl).then(function (navigatedClient) {
                                return navigatedClient ? navigatedClient.focus() : clients.openWindow(resolvedUrl);
                            });
                        }
                    } catch (e) {}
                }
            }
            if (clients.openWindow) {
                return clients.openWindow(resolvedUrl);
            }
        })
    );
});

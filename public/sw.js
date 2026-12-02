self.addEventListener('push', event => {
    let payload = {};

    try {
        payload = event.data ? event.data.json() : {};
    } catch (error) {
        payload = {
            body: event.data ? event.data.text() : ''
        };
    }

    const title = payload.title || 'Laundry Station';
    const options = {
        body: payload.body || 'Ada informasi terbaru dari Laundry Station.',
        icon: payload.icon || '/images/logo.png',
        badge: '/images/logo.png',
        tag: payload.id
            ? `laundry-notification-${payload.id}`
            : 'laundry-notification',
        renotify: false,
        data: {
            url: payload.url || '/'
        }
    };

    event.waitUntil(
        self.registration.showNotification(title, options)
    );
});

self.addEventListener('notificationclick', event => {
    event.notification.close();

    const targetPath = event.notification?.data?.url || '/';
    const targetUrl = new URL(targetPath, self.location.origin);

    if (targetUrl.origin !== self.location.origin) {
        return;
    }

    event.waitUntil(
        clients.matchAll({
            type: 'window',
            includeUncontrolled: true
        }).then(async windowClients => {
            for (const client of windowClients) {
                if (new URL(client.url).origin !== self.location.origin) {
                    continue;
                }

                if ('navigate' in client) {
                    await client.navigate(targetUrl.href);
                }

                return client.focus();
            }

            return clients.openWindow(targetUrl.href);
        })
    );
});

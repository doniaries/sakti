const CACHE_NAME = 'sakti-pwa-v16';
const urlsToCache = [
  '/offline.html',
  '/manifest.json',
  '/manifest-admin.json',
  '/fonts/material-symbols-rounded.woff2',
  '/icons/icon-192x192.png',
  '/icons/icon-512x512.png',
  '/icons/pwa-192x192.png',
  '/icons/pwa-512x512.png',
  '/images/geopark-silokek-96.png',
  '/images/logo-instansi-96.png',
  '/images/geopark-silokek.png',
  '/images/logo-instansi.png',
  '/sounds/sakti-notif.mp3'
];

self.addEventListener('install', function(event) {
  self.skipWaiting();
  event.waitUntil(
    caches.open(CACHE_NAME).then(function(cache) {
      return cache.addAll(urlsToCache);
    })
  );
});

self.addEventListener('activate', function(event) {
  event.waitUntil(
    caches.keys().then(function(cacheNames) {
      return Promise.all(
        cacheNames.map(function(cacheName) {
          if (cacheName !== CACHE_NAME) {
            return caches.delete(cacheName);
          }
        })
      );
    }).then(function() {
      return self.clients.claim();
    })
  );
});

self.addEventListener('fetch', function(event) {
  // Jangan pernah intercept request non-GET (mis. POST /admin/logout) atau endpoint logout!
  const url = new URL(event.request.url);
  if (
    event.request.method !== 'GET' ||
    url.pathname.endsWith('/logout')
  ) {
    return;
  }

  if (event.request.mode === 'navigate') {
    event.respondWith(
      fetch(event.request).catch(function() {
        return caches.match('/offline.html');
      })
    );
    return;
  }

  if (
    url.pathname.startsWith('/livewire') ||
    url.pathname.startsWith('/mobile') ||
    url.pathname.startsWith('/admin')
  ) {
    return;
  }

  const isStaticAsset =
    url.origin === self.location.origin &&
    (url.pathname.startsWith('/fonts/') ||
      url.pathname.startsWith('/build/') ||
      url.pathname.startsWith('/images/') ||
      url.pathname.startsWith('/icons/') ||
      url.pathname.startsWith('/sounds/') ||
      url.pathname.startsWith('/css/') ||
      url.pathname.startsWith('/js/'));

  if (isStaticAsset) {
    event.respondWith(
      caches.match(event.request).then(function(cached) {
        if (cached) return cached;
        return fetch(event.request).then(function(response) {
          if (response && response.ok) {
            const copy = response.clone();
            caches.open(CACHE_NAME).then(function(cache) {
              cache.put(event.request, copy);
            });
          }
          return response;
        });
      })
    );
    return;
  }

  event.respondWith(
    fetch(event.request).catch(function() {
      return caches.match(event.request);
    })
  );
});

self.addEventListener('push', function(event) {
  let data = { title: 'SAKTI Mobile', body: 'Ada pemberitahuan baru.', url: '/mobile/dashboard' };
  if (event.data) {
    try {
      data = Object.assign(data, event.data.json());
    } catch (e) {
      data.body = event.data.text();
    }
  }

  const targetUrl = (data.data && data.data.url) || data.url || '/mobile/dashboard';

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function(clientList) {
      const hasOpenClient = clientList.length > 0;
      if (hasOpenClient) {
        clientList.forEach(function(client) {
          client.postMessage({
            type: 'sakti-push-toast',
            title: data.title,
            body: data.body,
            url: targetUrl
          });
        });
      }

      return self.registration.showNotification(data.title, {
        body: data.body,
        icon: data.icon || '/icons/icon-192x192.png?v=2',
        badge: data.badge || '/icons/icon-192x192.png?v=2',
        vibrate: [200, 100, 200],
        sound: '/sounds/sakti-notif.mp3',
        silent: hasOpenClient,
        data: { url: targetUrl },
        tag: 'sakti-push-' + Date.now(),
        renotify: true
      });
    })
  );
});

self.addEventListener('notificationclick', function(event) {
  event.notification.close();
  const targetUrl = (event.notification.data && event.notification.data.url) || '/mobile/dashboard';
  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then(function(clientList) {
      for (const client of clientList) {
        if (client.url.includes('/mobile') && 'focus' in client) {
          client.navigate(targetUrl);
          return client.focus();
        }
      }
      if (clients.openWindow) {
        return clients.openWindow(targetUrl);
      }
    })
  );
});

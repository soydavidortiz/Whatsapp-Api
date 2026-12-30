// 📁 sw.js - Service Worker para WhatsApp API Messenger
const APP_VERSION = '2.1.0';
const CACHE_NAME = `wa-messenger-${APP_VERSION}`;
const OFFLINE_PAGE = './offline.html';

// Assets críticos para funcionamiento offline (rutas reales del proyecto)
const PRE_CACHE_ASSETS = [
  './manifest.json',
  './assets/css/styles.css',
  './assets/css/animations.css',
  './js/main.js',
  './assets/notification.mp3',
  './assets/icons/escudopng.png',
  './assets/icons/icon-192x192.png',
  OFFLINE_PAGE
];

// Nunca cachear peticiones al backend (API, webhook, media-proxy, uploads)
function isBackendRequest(url) {
  return url.pathname.includes('/backend/') ||
         url.pathname.includes('/frontend/chat/uploads/');
}

// Estrategia: Cache First with Network Fallback
const cacheFirst = async (request) => {
  const cache = await caches.open(CACHE_NAME);
  const cachedResponse = await cache.match(request);
  if (cachedResponse) return cachedResponse;
  return fetch(request);
};

// Estrategia: Network First with Cache Fallback
const networkFirst = async (request) => {
  try {
    const networkResponse = await fetch(request);

    if (networkResponse && networkResponse.ok) {
      const cache = await caches.open(CACHE_NAME);
      cache.put(request, networkResponse.clone());
      return networkResponse;
    }

    throw new Error('Network response failed');
  } catch (error) {
    const cachedResponse = await caches.match(request);
    return cachedResponse || caches.match(OFFLINE_PAGE);
  }
};

// Evento: Install
self.addEventListener('install', (event) => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then((cache) => cache.addAll(PRE_CACHE_ASSETS))
      .then(() => self.skipWaiting())
      .catch((error) => {
        console.error('❌ Error en install del Service Worker:', error);
      })
  );
});

// Evento: Activate
self.addEventListener('activate', (event) => {
  event.waitUntil(
    caches.keys()
      .then((cacheNames) => {
        return Promise.all(
          cacheNames.map((name) => {
            if (name !== CACHE_NAME) {
              return caches.delete(name);
            }
          })
        );
      })
      .then(() => self.clients.claim())
  );
});

// Evento: Fetch
self.addEventListener('fetch', (event) => {
  const { request } = event;
  const url = new URL(request.url);

  // Excluir solicitudes no GET, de otro origen o del backend
  if (request.method !== 'GET' || url.origin !== self.location.origin || isBackendRequest(url)) {
    return;
  }

  // Rangos (audio/video) => dejar pasar al navegador
  if (request.headers.get('range')) {
    return;
  }

  const accept = request.headers.get('accept') || '';

  // HTML => Network First
  if (accept.includes('text/html')) {
    event.respondWith(networkFirst(request));
    return;
  }

  // Assets estáticos => Cache First
  event.respondWith(cacheFirst(request));
});

// Evento: Push Notifications
self.addEventListener('push', (event) => {
  let data = {};

  try {
    data = event.data ? event.data.json() : {};
  } catch (e) {
    data = {
      title: 'WhatsApp API',
      body: event.data ? event.data.text() : 'Nuevo mensaje en WhatsApp API'
    };
  }

  const options = {
    body: data.body || 'Nuevo mensaje en WhatsApp API',
    icon: './assets/icons/icon-192x192.png',
    badge: './assets/icons/icon-192x192.png',
    vibrate: [200, 100, 200],
    data: {
      url: data.url || './'
    }
  };

  event.waitUntil(
    self.registration.showNotification(data.title || 'WhatsApp API', options)
  );
});

// Evento: Click en notificación
self.addEventListener('notificationclick', (event) => {
  event.notification.close();

  event.waitUntil(
    clients.matchAll({ type: 'window', includeUncontrolled: true }).then((clientList) => {
      const targetUrl = event.notification.data?.url || './';

      for (const client of clientList) {
        if ('focus' in client) {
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

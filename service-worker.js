const CACHE_NAME = 'medical-distribution-v2';

// SEULEMENT les assets statiques - JAMAIS les pages PHP
const urlsToCache = [
  '/Medicale/assets/css/style.css',
  '/Medicale/logo.png',
  '/Medicale/favicon.ico'
];

self.addEventListener('install', event => {
  event.waitUntil(
    caches.open(CACHE_NAME)
      .then(cache => {
        console.log('Cache ouvert - assets statiques uniquement');
        return cache.addAll(urlsToCache).catch(err => {
          console.log('Erreur cache:', err);
        });
      })
  );
  self.skipWaiting();
});

self.addEventListener('fetch', event => {
  const url = new URL(event.request.url);
  
  // Ne JAMAIS mettre en cache les fichiers PHP - ils contiennent des données de session
  if (url.pathname.endsWith('.php') || url.pathname === '/' || url.pathname.endsWith('/')) {
    event.respondWith(fetch(event.request));
    return;
  }
  
  // Ne pas mettre en cache les requêtes API
  if (url.pathname.includes('/api/')) {
    event.respondWith(fetch(event.request));
    return;
  }
  
  if (url.protocol !== 'http:' && url.protocol !== 'https:') {
    return;
  }
  
  if (event.request.method !== 'GET') {
    return;
  }
  
  // Seulement mettre en cache les assets statiques (CSS, JS, images)
  const isStaticAsset = url.pathname.match(/\.(css|js|png|jpg|jpeg|gif|ico|woff|woff2|ttf|svg)$/);
  
  if (isStaticAsset) {
    event.respondWith(
      caches.match(event.request)
        .then(response => {
          if (response) {
            return response;
          }
          return fetch(event.request).then(
            response => {
              if (!response || response.status !== 200) {
                return response;
              }
              const responseToCache = response.clone();
              caches.open(CACHE_NAME)
                .then(cache => {
                  cache.put(event.request, responseToCache);
                });
              return response;
            }
          );
        })
    );
  } else {
    // Pour tout le reste, toujours aller chercher sur le réseau
    event.respondWith(fetch(event.request));
  }
});

self.addEventListener('activate', event => {
  // Supprimer TOUS les anciens caches pour forcer le rechargement
  event.waitUntil(
    caches.keys().then(cacheNames => {
      return Promise.all(
        cacheNames.map(cacheName => {
          if (cacheName !== CACHE_NAME) {
            console.log('Suppression ancien cache:', cacheName);
            return caches.delete(cacheName);
          }
        })
      );
    })
  );
  // Prendre le contrôle immédiatement
  self.clients.claim();
});

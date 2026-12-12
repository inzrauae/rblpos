// Minimal service worker so the POS can be installed as an app.
// It never caches pages or data: sales always go straight to the server.
self.addEventListener('install', () => self.skipWaiting());
self.addEventListener('activate', (event) => event.waitUntil(self.clients.claim()));
self.addEventListener('fetch', () => {});

// Service worker désactivé — tous les assets sont servis depuis le réseau
self.addEventListener('install', e => self.skipWaiting());
self.addEventListener('activate', e => self.clients.claim());

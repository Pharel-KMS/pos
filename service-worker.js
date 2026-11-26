const CACHE='smartpos-shell-v1.8.3';
const ASSETS=['favicon.ico','assets/css/app.css','assets/js/app.js','assets/vendor/qrcode.js','assets/vendor/qr-generator.js','assets/images/product-placeholder.svg','assets/audio/Beep.wav','assets/icons/favicon.ico','assets/icons/favicon-32.png','assets/icons/favicon-48.png','assets/icons/apple-touch-icon.png','assets/icons/icon-192.png','assets/icons/icon-512.png','manifest.webmanifest'];
self.addEventListener('install',e=>e.waitUntil(caches.open(CACHE).then(c=>c.addAll(ASSETS)).then(()=>self.skipWaiting())));
self.addEventListener('activate',e=>e.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',e=>{
  if(e.request.method!=='GET') return;
  const url=new URL(e.request.url);
  if(url.pathname.includes('/assets/') || url.pathname.endsWith('/manifest.webmanifest')){
    e.respondWith(caches.match(e.request).then(r=>r||fetch(e.request).then(x=>{const c=x.clone();caches.open(CACHE).then(k=>k.put(e.request,c));return x;})));
  }
});

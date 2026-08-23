const CACHE='prumo-shell-v2725';
const SHELL=['/css/prumo.css?v=2725','/js/prumo.js?v=2725','/favicon.svg','/manifest.webmanifest','/icons/prumo-192.png','/icons/prumo-512.png'];
self.addEventListener('install',event=>event.waitUntil(caches.open(CACHE).then(cache=>cache.addAll(SHELL)).then(()=>self.skipWaiting())));
self.addEventListener('activate',event=>event.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(key=>key!==CACHE).map(key=>caches.delete(key)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',event=>{
  if(event.request.method!=='GET')return;
  const url=new URL(event.request.url);
  if(url.origin!==location.origin)return;
  if(url.pathname.startsWith('/css/')||url.pathname.startsWith('/js/')){
    event.respondWith(fetch(event.request).then(response=>{const clone=response.clone();caches.open(CACHE).then(cache=>cache.put(event.request,clone));return response;}).catch(()=>caches.match(event.request)));
    return;
  }
  if(url.pathname.startsWith('/icons/')||url.pathname==='/favicon.svg'||url.pathname==='/manifest.webmanifest'){
    event.respondWith(caches.match(event.request).then(hit=>hit||fetch(event.request).then(response=>{const clone=response.clone();caches.open(CACHE).then(cache=>cache.put(event.request,clone));return response;})));
  }
});

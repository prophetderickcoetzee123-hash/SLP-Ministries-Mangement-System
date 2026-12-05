// Minimal service worker — cache static assets only; NEVER cache pages.
const CACHE='slpm-v2';
const ASSETS=['/assets/css/app.css','/assets/css/design-system.css','/assets/css/premium.css','/assets/js/app.js','/manifest.json'];
self.addEventListener('install',e=>{e.waitUntil(caches.open(CACHE).then(c=>c.addAll(ASSETS)).then(()=>self.skipWaiting()))});
self.addEventListener('activate',e=>{e.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>k!==CACHE).map(k=>caches.delete(k)))).then(()=>clients.claim()))});
self.addEventListener('fetch',e=>{
  if(e.request.method!=='GET')return;
  const url=new URL(e.request.url);
  // Only handle same-origin static assets - let all page navigations hit the network.
  if(url.origin!==location.origin||!url.pathname.includes('/assets/'))return;
  e.respondWith(caches.match(e.request).then(r=>r||fetch(e.request).then(res=>{
    if(res.ok){const cl=res.clone();caches.open(CACHE).then(c=>c.put(e.request,cl))}
    return res;
  }).catch(()=>caches.match(e.request))));
});

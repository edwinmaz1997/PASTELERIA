/* Recibe los avisos aunque la página esté cerrada. No guarda páginas en caché. */
self.addEventListener('install',()=>self.skipWaiting());
self.addEventListener('activate',e=>e.waitUntil(self.clients.claim()));
self.addEventListener('push',e=>{let d={};try{d=e.data.json()}catch(x){}
  e.waitUntil(self.registration.showNotification(d.title||'Nuevo aviso',{body:d.body||'',tag:'a'+(d.id||0),icon:d.icon||'assets/icon.png',badge:'assets/icon.png',vibrate:[250,120,250],data:{url:d.url||'index.php?p=mesas'}}))});
self.addEventListener('notificationclick',e=>{e.notification.close();const u=new URL(e.notification.data&&e.notification.data.url||'index.php',self.registration.scope).href;
  e.waitUntil(self.clients.matchAll({type:'window',includeUncontrolled:true}).then(async l=>{const c=l.find(x=>x.url.startsWith(self.registration.scope)&&!x.url.includes('menu.php'));if(c){try{await c.focus();return await c.navigate(u)}catch(x){}}return self.clients.openWindow(u)}))});

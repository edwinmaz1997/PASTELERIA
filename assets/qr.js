/* Dibuja un cartel por mesa con su QR, listo para descargar e imprimir */
async function drawQRs(b){let L=null;if(b.logo){L=new Image();L.src=b.logo;try{await L.decode()}catch(e){L=null}}try{await document.fonts.load('700 60px Bricolage')}catch(e){}
  const fit=(x,t,w,s)=>{do{x.font=`700 ${s}px Bricolage, sans-serif`;s-=2}while(x.measureText(t).width>w&&s>16)};
  $$('canvas[data-u]').forEach(c=>{const x=c.getContext('2d'),q=qrcode(0,L?'H':'M');q.addData(c.dataset.u);q.make();x.fillStyle=b.color;x.fillRect(0,0,720,900);x.fillStyle=b.on;x.textAlign='center';x.textBaseline='middle';fit(x,b.name,640,46);x.fillText(b.name,360,62);
    x.fillStyle='#fff';x.beginPath();x.roundRect?x.roundRect(60,112,600,600,28):x.rect(60,112,600,600);x.fill();
    const n=q.getModuleCount(),m=Math.floor(536/n),o=360-m*n/2,y=412-m*n/2;x.fillStyle='#000';for(let r=0;r<n;r++)for(let k=0;k<n;k++)if(q.isDark(r,k))x.fillRect(Math.round(o)+k*m,Math.round(y)+r*m,m,m);
    if(L){const z=104;x.fillStyle='#fff';x.beginPath();x.arc(360,412,z/2+9,0,7);x.fill();x.save();x.beginPath();x.arc(360,412,z/2,0,7);x.clip();const k=Math.max(z/L.width,z/L.height);x.drawImage(L,360-L.width*k/2,412-L.height*k/2,L.width*k,L.height*k);x.restore()}
    x.fillStyle=b.on;fit(x,c.dataset.n,640,72);x.fillText(c.dataset.n,360,778);x.font='500 30px Figtree, sans-serif';x.fillText('Escanea para ver el menú y pedir',360,846)});
  const dl=c=>{const a=document.createElement('a');a.download='QR '+c.dataset.n.replace(/[^\p{L}\d ._-]/gu,'')+'.png';a.href=c.toDataURL('image/png');a.click()};
  document.addEventListener('click',async e=>{const d=e.target.closest('[data-dl]');if(d)dl($('canvas',d.closest('.qrc')));if(e.target.closest('#all'))for(const c of $$('canvas[data-u]')){dl(c);await new Promise(r=>setTimeout(r,350))}})}

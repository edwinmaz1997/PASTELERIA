/* Plano de mesas en vivo */
let area=sessionStorage.area||'',last='',known=null;
const KIND={mesero:'pide atención',cuenta:'pide la cuenta'};
/* Coloca hasta 10 sillas alrededor de la mesa; las primeras N se pintan con el color de cada persona */
function chairs(m){const n=Math.min(+m.capacity||4,10),on=m.order?+m.order.guests:0,round=m.shape==='redonda';let h='';
  for(let i=0;i<n;i++){let x,y,a;if(round){const t=i/n*2*Math.PI-Math.PI/2;x=50+47*Math.cos(t);y=50+45*Math.sin(t);a=t*180/Math.PI+90}
    else{const S=[[],[],[],[]];[0,2,1,3,0,2,0,2,1,3].slice(0,n).forEach((s,k)=>S[s].push(k));const s=S.findIndex(z=>z.includes(i)),p=(S[s].indexOf(i)+1)/(S[s].length+1)*100,q=14+p*.72;[x,y,a]=[[q,6,0],[95,q,90],[q,94,180],[5,q,270]][s]}
    h+=`<i class="c${i<on?' on':''}" style="left:calc(${x}% - 15px);top:calc(${y}% - 7px);transform:rotate(${a}deg);--gc:var(--g${i%8})"></i>`}
  return h}
const ago=m=>m<60?m+' min':Math.floor(m/60)+' h '+m%60+' min';
function card(m){const o=m.order;let st='<small>Libre</small>',cls='',b='';
  if(o){cls=' busy';st=`<b>${fm(o.total-o.paid)}</b><small>${ago(o.mins)}</small>`;if(+o.waiting)b=`${o.waiting} por confirmar`;else if(+o.vouchers)b='Voucher';else if(+o.ready)b='Servir';if(b)cls+=' alert'}
  return `<button class="mesa ${m.shape}${cls}" data-m="${m.id}" data-o="${o?o.id:''}">${chairs(m)}${b?`<span class="badge">${b}</span>`:''}<span class="t"><strong>${esc(m.name)}</strong>${st}</span></button>`}
let R;function draw(){
  const none=R.mesas.filter(m=>!m.area_id||!R.areas.some(a=>a.id==m.area_id)),cnt=l=>l.filter(m=>m.order).length+'/'+l.length;
  if(area&&!R.areas.some(a=>a.id==area))area='';
  $('#areas').innerHTML=R.areas.length?[['','Todas',R.mesas],...R.areas.map(a=>[a.id,a.name,R.mesas.filter(m=>m.area_id==a.id)])].map(([i,n,l])=>`<button class="chip${i==area?' on':''}" data-a="${i}">${esc(n)} <small style="color:inherit">${cnt(l)}</small></button>`).join(''):'';
  const groups=R.areas.filter(a=>!area||a.id==area).map(a=>[a.name,R.mesas.filter(m=>m.area_id==a.id)]);if(!area&&none.length)groups.push([R.areas.length?'Sin sección':'',none]);
  $('#floor').innerHTML=(R.loose.length?`<h2 style="margin:16px 0 8px">Pedidos sin mesa</h2><div class="list">${R.loose.map(o=>`<a class="lrow" href="index.php?p=orden&id=${o.id}"><div class="m"><strong>#${o.number} ${esc(o.label||(o.type==='llevar'?'Para llevar':'Mostrador'))}</strong><small>Hace ${ago(o.mins)}</small></div>${+o.ready?'<span class="pill warn">Listo</span>':''}<span class="amt">${fm(o.total-o.paid)}</span></a>`).join('')}</div>`:'')
   +groups.filter(g=>g[1].length).map(([n,l])=>`${n?`<h2 style="margin:20px 0 0">${esc(n)}</h2>`:''}<div class="floor">${l.map(card).join('')}</div>`).join('')
   +(R.mesas.length?'':`<div class="blank"><h2>Aún no hay mesas</h2><p>El propietario puede crearlas por secciones y descargar el QR de cada una en Mi negocio.</p><a class="btn pri" href="index.php?p=configuracion&r=mesas">Crear mesas</a></div>`);
  $('#calls').innerHTML=R.calls.map(c=>`<div class="call">${ic('bell')}<span>${esc(c.mesa)} ${KIND[c.kind]||''}${c.detail?': '+esc(c.detail):''}</span><button class="btn sm" data-c="${c.id}">Atendido</button></div>`).join('')}
function beep(){try{const a=new(window.AudioContext||window.webkitAudioContext)(),o=a.createOscillator(),g=a.createGain();o.frequency.value=880;g.gain.value=.12;o.connect(g).connect(a.destination);o.start();o.stop(a.currentTime+.18)}catch(e){}}
async function load(){const r=await api('mesas',{_get:{}},!!R);if(!r)return;R=r;const s=JSON.stringify(r);if(s!==last){last=s;draw()}
  const k=new Set([...r.calls.map(c=>'c'+c.id),...r.mesas.filter(m=>m.order&&+m.order.waiting).map(m=>'w'+m.order.id+'-'+m.order.waiting),...r.mesas.filter(m=>m.order&&+m.order.vouchers).map(m=>'v'+m.order.id)]);if(known&&[...k].some(x=>!known.has(x)))beep();known=k}
$('#areas').onclick=e=>{const b=e.target.closest('[data-a]');if(b){area=sessionStorage.area=b.dataset.a;draw()}};
$('#calls').onclick=async e=>{const b=e.target.closest('[data-c]');if(b&&await api('call_done',{id:b.dataset.c}))load()};
$('#floor').onclick=async e=>{const b=e.target.closest('[data-m]');if(!b)return;if(b.dataset.o){location.href='index.php?p=orden&id='+b.dataset.o;return}b.disabled=true;const r=await api('open',{mesa_id:b.dataset.m});if(r)location.href='index.php?p=orden&id='+r.id;else b.disabled=false};
poll(load,5000);

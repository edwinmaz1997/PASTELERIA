/* Utilidades comunes del panel */
const $=(s,e=document)=>e.querySelector(s),$$=(s,e=document)=>[...e.querySelectorAll(s)];
const CUR=window.CUR||'Q',CSRF=($('meta[name=csrf]')||{}).content||'';
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const fm=n=>CUR+Number(n||0).toLocaleString('en-US',{minimumFractionDigits:2,maximumFractionDigits:2});
const fq=n=>String(+Number(n).toFixed(2));
const ic=n=>`<svg class="ic" aria-hidden="true"><use href="#i-${n}"/></svg>`;
function toast(m,bad){let t=$('#toasts');if(!t){t=document.createElement('div');t.id='toasts';t.setAttribute('role','status');if(t.showPopover)t.popover='manual';document.body.append(t)}
  if(t.showPopover){try{t.hidePopover()}catch(e){}t.showPopover()}
  const d=document.createElement('div');d.className='toast'+(bad?' bad':'');d.textContent=m;t.append(d);setTimeout(()=>{d.remove();if(!t.children.length&&t.hidePopover)try{t.hidePopover()}catch(e){}},bad?5000:2600)}
async function call(url,data,quiet){
  const o={headers:{'X-CSRF':CSRF},credentials:'same-origin'};
  if(data){o.method='POST';if(data instanceof FormData)o.body=data;else{o.body=new FormData();for(const k in data)if(data[k]!=null)o.body.append(k,data[k])}}
  let r;try{const x=await fetch(url,o);r=await x.json()}catch(e){if(!quiet)toast('Sin conexión. Revisa tu internet e intenta de nuevo.',1);return null}
  if(r.login){location.href='index.php';return null}
  if(!r.ok){if(!quiet)toast(r.error||'No se pudo completar.',1);return null}return r}
const api=(a,d,q)=>call('api.php?a='+a+(d&&d._get?'&'+new URLSearchParams(d._get):''),d&&d._get?null:d,q);
/* Consulta periódica que se detiene cuando la pantalla no está a la vista */
function poll(fn,ms){let busy=0;const go=async()=>{if(document.hidden||busy)return;busy=1;try{await fn()}finally{busy=0}};setInterval(go,ms);document.addEventListener('visibilitychange',go);return go()}
/* Ventana creada desde código. body: html. Devuelve el <dialog>. */
function sheet(title,body,foot='',small){const d=document.createElement('dialog');d.className='sheet'+(small?' small':'');d.innerHTML=`<div class="sheet-h"><h2>${esc(title)}</h2><button type="button" class="ib" data-close aria-label="Cerrar">${ic('x')}</button></div><div class="sheet-b">${body}</div>${foot?`<div class="sheet-f">${foot}</div>`:''}`;document.body.append(d);d.addEventListener('close',()=>d.remove());d.showModal();return d}
function ask(title,text,yes='Sí, continuar',bad){return new Promise(res=>{const d=sheet(title,`<p>${esc(text)}</p>`,`<button class="btn" data-close>Cancelar</button><button class="btn ${bad?'bad':'pri'}" data-y>${esc(yes)}</button>`,1);let ok=false;$('[data-y]',d).onclick=()=>{ok=true;d.close()};d.addEventListener('close',()=>res(ok))})}
function askText(title,label,val='',yes='Guardar',attr=''){return new Promise(res=>{const d=sheet(title,`<label class="f"><span>${esc(label)}</span><input value="${esc(val)}" ${attr}></label>`,`<button class="btn" data-close>Cancelar</button><button class="btn pri" data-y>${esc(yes)}</button>`,1);let out=null;const i=$('input',d);i.focus();i.select();const ok=()=>{if(i.value.trim()===''&&!('opt'in i.dataset)){i.focus();return}out=i.value.trim();d.close()};$('[data-y]',d).onclick=ok;i.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();ok()}};d.addEventListener('close',()=>res(out))})}
document.addEventListener('click',e=>{
  if(e.target.closest('[data-print]')){print();return}
  const c=e.target.closest('[data-close]');if(c){c.closest('dialog').close();return}
  if(e.target.tagName==='DIALOG'&&e.target.open){const r=e.target.getBoundingClientRect();if((e.clientX||e.clientY)&&(e.clientY<r.top||e.clientY>r.bottom||e.clientX<r.left||e.clientX>r.right)&&!$('form',e.target))e.target.close();return}
  const o=e.target.closest('[data-open]');if(!o)return;const d=document.getElementById(o.dataset.open);if(!d)return;const f=$('form',d);
  if(f&&d.id!=='mas'){f.reset();$$('input[name=id]',f).forEach(i=>i.value='');const h=$('[data-title]',d);if(h)h.textContent=o.dataset.title||h.dataset.title;
    if(o.dataset.fill){const v=JSON.parse(o.dataset.fill);for(const k in v)$$(`[name="${k}"]`,f).forEach(i=>{if(i.type==='checkbox')i.checked=+v[k]===1;else if(i.type==='radio')i.checked=i.value===String(v[k]);else if(i.type!=='file')i.value=v[k]??''})}
    f.dispatchEvent(new Event('filled'))}
  d.showModal()});
document.addEventListener('submit',async e=>{const f=e.target;
  if(f.dataset.confirm&&!f._ok){e.preventDefault();if(await ask('Confirmar',f.dataset.confirm)){f._ok=1;f.requestSubmit()}return}
  if(f.method==='post')setTimeout(()=>$$('button:not([type=button])',f).forEach(b=>b.disabled=true))});
addEventListener('pageshow',()=>$$('form button:disabled').forEach(b=>b.disabled=false));
$$('.bar select').forEach(s=>s.addEventListener('change',()=>s.form.submit()));
/* Detalle al pasar o tocar una barra de las gráficas */
(()=>{let t;const show=e=>{const x=e.target.closest&&e.target.closest('[data-tip]');if(!x){if(t)t.remove();t=null;return}if(!t){t=document.createElement('div');t.id='tip';document.body.append(t)}t.textContent=x.dataset.tip;const r=($('i',x)||x).getBoundingClientRect();t.style.left=Math.min(innerWidth-90,Math.max(90,r.left+r.width/2))+'px';t.style.top=Math.max(40,r.top)+'px'};['pointerover','focusin','click'].forEach(k=>document.addEventListener(k,show));addEventListener('scroll',()=>{if(t){t.remove();t=null}},true)})();
/* iPhone ignora user-scalable=no: se bloquea el gesto de pellizco y el doble toque */
['gesturestart','gesturechange'].forEach(k=>document.addEventListener(k,e=>e.preventDefault(),{passive:false}));
document.addEventListener('touchmove',e=>{if(e.touches.length>1&&e.cancelable)e.preventDefault()},{passive:false});
document.addEventListener('dblclick',e=>e.preventDefault());
/* Pregunta si la cuenta es una sola o separada; si es separada, cuántas personas y sus nombres.
   people: [{id,name}] que ya están; you: true si la primera es quien responde. get() devuelve {split,people} o null si falta elegir. */
function accForm(host,{split=null,people=[],you=false,onpick,canDel=()=>true,onremove}={}){let n=Math.max(2,people.length),L=people.map(p=>({...p}));const min=()=>Math.max(1,L.filter(p=>p.id).length);while(L.length<n)L.push({name:''});
  host.innerHTML=`<div class="opt acc"><button type="button" data-sp="0"><span>Una sola cuenta<small>Una persona paga todo</small></span></button><button type="button" data-sp="1"><span>Cuentas separadas<small>Cada quien paga lo que pidió</small></span></button></div><div class="accn" hidden><div class="tot"><strong>¿Cuántas personas son?</strong><span class="step"><button type="button" data-pn="-1" aria-label="Menos">${ic('minus')}</button><b></b><button type="button" data-pn="1" aria-label="Más">${ic('plus')}</button></span></div><div class="pns"></div></div>`;
  const ui=()=>{$$('.acc button',host).forEach(b=>{const on=split!==null&&+b.dataset.sp===+split;b.classList.toggle('on',on);b.setAttribute('aria-pressed',on)});$('.accn',host).hidden=!split;$('.step b',host).textContent=n;
    $('.pns',host).innerHTML=L.slice(0,n).map((p,i)=>`<label class="pn" style="--gc:var(--g${i%8})"><span class="sq"></span>${you&&!i?`<b>${esc(p.name)} (tú)</b>`:`<input data-pi="${i}" maxlength="40" value="${esc(p.name)}" placeholder="Persona ${i+1}" aria-label="Nombre de la persona ${i+1}" autocomplete="off">${!p.id||onremove&&canDel(p)?`<button type="button" class="ib bad" data-px="${i}" aria-label="Quitar ${esc(p.name||'persona '+(i+1))}">${ic('trash')}</button>`:''}`}</label>`).join('')};ui();
  host.addEventListener('input',e=>{const i=e.target.dataset.pi;if(i!=null)L[i].name=e.target.value});
  host.addEventListener('click',e=>{const b=e.target.closest('button');if(!b)return;e.preventDefault();if(b.dataset.sp){split=+b.dataset.sp;ui();onpick&&onpick(split)}if(b.dataset.px){const i=+b.dataset.px,p=L[i],go=()=>{L.splice(L.indexOf(p),1);n=Math.max(1,n-1);ui()};if(p.id)Promise.resolve(onremove(p)).then(ok=>ok&&go());else if(n>1)go();return}if(b.dataset.pn){n=Math.max(min(),Math.min(30,n+ +b.dataset.pn));while(L.length<n)L.push({name:''});ui()}});
  return {first:v=>{if(v!=null){L[0].name=v;ui()}return L[0].name},get:()=>{if(split===null){toast('Elige cómo será la cuenta',1);return null}return {split,people:split?L.slice(0,n).map((p,i)=>({id:p.id,name:p.name.trim()||'Persona '+(i+1)})):L.filter(p=>p.id||p.name.trim()).slice(0,Math.max(1,people.length))}}}}
/* Filas de opciones: muestra las primeras que caben y el resto en "Ver más", con todas en una ventana */
function fitChips(one){(one?[one]:$$('.chips.fit')).forEach(c=>{$$('.vm',c).forEach(x=>x.remove());const l=$$('.chip',c);l.forEach(x=>x.hidden=false);if(!c.clientWidth||c.scrollWidth<=c.clientWidth+1)return;
  const m=document.createElement('button');m.type='button';m.className='chip vm';m.innerHTML='Ver más'+ic('down');c.append(m);for(let i=l.length-1;i>=0&&c.scrollWidth>c.clientWidth+1;i--)if(!l[i].classList.contains('on'))l[i].hidden=true;
  m.onclick=e=>{e.stopPropagation();const s=sheet(c.dataset.title||'Opciones',`<div class="tgrid">${l.map((x,i)=>`<button type="button" data-n="${i}" class="${x.classList.contains('on')?'on':''}">${x.innerHTML}</button>`).join('')}</div>`,'',1);s.addEventListener('click',e=>{const b=e.target.closest('[data-n]');if(b){s.close();l[b.dataset.n].click()}})}})}
/* Paginación en pantalla para listas ya cargadas; al imprimir salen todas las filas */
function pages(box){const per=+box.dataset.pages,rows=[...box.children],tot=rows.length,last=Math.ceil(tot/per);if(last<2)return;const nav=document.createElement('nav');nav.className='pager noprint';nav.setAttribute('aria-label','Páginas');(box.closest('.tw')||box).after(nav);let n=1;
  const ui=()=>{rows.forEach((r,i)=>r.classList.toggle('pgx',i<(n-1)*per||i>=n*per));let h='',p=0;for(let k=1;k<=last;k++)if(k===1||k===last||Math.abs(k-n)<=1){if(p&&k-p>1)h+='<span class="gap">…</span>';h+=k===n?`<b aria-current="page">${k}</b>`:`<button type="button" data-k="${k}">${k}</button>`;p=k}
    nav.innerHTML=`<small>${(n-1)*per+1} a ${Math.min(tot,n*per)} de ${tot}</small><div>${n>1?`<button type="button" data-k="${n-1}" aria-label="Anterior">${ic('back')}</button>`:''}${h}${n<last?`<button type="button" data-k="${n+1}" aria-label="Siguiente">${ic('next')}</button>`:''}</div>`};
  nav.onclick=e=>{const b=e.target.closest('[data-k]');if(b){n=+b.dataset.k;ui()}};ui()}
$$('[data-pages]').forEach(pages);fitChips();let _fw=innerWidth;addEventListener('resize',()=>{if(innerWidth!==_fw){_fw=innerWidth;fitChips()}});if(document.fonts)document.fonts.ready.then(()=>fitChips());
/* Buscador automático: al escribir, y al tocar filtros, categorías o páginas, se actualiza solo la lista */
(()=>{const bar=$('main>.bar');if(!bar)return;const inp=$('input[type=search]',bar),P='.chips.fit,.list,.blank,.pager';let t,ctl;
  const after=root=>{const b=$('main>.bar',root),o=[];for(let e=b&&b.nextElementSibling;e;e=e.nextElementSibling)if(e.matches(P))o.push(e);return o};
  async function go(url,typing){if(ctl)ctl.abort();ctl=new AbortController();const c=ctl;bar.classList.add('busy');let d;
    try{const r=await fetch(url,{signal:c.signal,credentials:'same-origin'});if(!r.ok||r.redirected)throw 0;d=new DOMParser().parseFromString(await r.text(),'text/html');if(!$('main>.bar',d))throw 0}catch(e){if(e&&e.name==='AbortError')return;location.href=url;return}
    if(c!==ctl)return;const nb=$('main>.bar',d);$$('dialog[open]',bar).forEach(x=>x.close());after(document).forEach(e=>e.remove());let at=bar;after(d).forEach(e=>{const n=document.adoptNode(e);at.after(n);at=n});
    $$('.fil,dialog,input[type=hidden]',bar).forEach(e=>e.remove());$$('.fil,dialog,input[type=hidden]',nb).forEach(e=>bar.append(document.adoptNode(e)));if(!typing)inp.value=$('input[type=search]',nb).value;
    history.replaceState(null,'',url);bar.classList.remove('busy');$$('main>[data-pages]').forEach(pages);fitChips()}
  const url=()=>{const q=new URLSearchParams(new FormData(bar));if(!q.get('s'))q.delete('s');return 'index.php?'+q};
  inp.addEventListener('input',()=>{clearTimeout(t);t=setTimeout(()=>go(url(),1),300)});bar.addEventListener('submit',e=>{e.preventDefault();clearTimeout(t);go(url(),1);inp.blur()});
  document.addEventListener('click',e=>{if(e.ctrlKey||e.metaKey||e.shiftKey)return;const a=e.target.closest('main>.chips.fit a,main>.pager a,main>.bar dialog a');if(!a)return;e.preventDefault();const pg=a.closest('.pager');go(a.getAttribute('href')).then(()=>{if(pg)scrollTo(0,Math.max(0,bar.offsetTop-70))})})})();

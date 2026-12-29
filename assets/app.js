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
function askText(title,label,val='',yes='Guardar',attr=''){return new Promise(res=>{const d=sheet(title,`<label class="f"><span>${esc(label)}</span><input value="${esc(val)}" ${attr}></label>`,`<button class="btn" data-close>Cancelar</button><button class="btn pri" data-y>${esc(yes)}</button>`,1);let out=null;const i=$('input',d);i.focus();i.select();const ok=()=>{if(i.value.trim()===''){i.focus();return}out=i.value.trim();d.close()};$('[data-y]',d).onclick=ok;i.onkeydown=e=>{if(e.key==='Enter'){e.preventDefault();ok()}};d.addEventListener('close',()=>res(out))})}
document.addEventListener('click',e=>{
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

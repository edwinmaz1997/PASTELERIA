/* Manual: buscar temas, abrir el que se enlaza y desplegar todo al imprimir */
(()=>{const nz=s=>s.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g,''),D=$$('.msec details').map(d=>({d,t:nz(d.textContent),h:nz($('summary',d).textContent)}));
$('#mq').addEventListener('input',e=>{const w=nz(e.target.value.trim()).split(/\s+/).filter(x=>x.length>1);let n=0;D.forEach(x=>{const ok=w.every(k=>x.t.includes(k)||nz(x.d.closest('.msec').querySelector('h2').textContent).includes(k));x.d.hidden=!ok;if(ok)n++});const few=w.length&&n<=3;D.forEach(x=>x.d.open=!!(few&&!x.d.hidden));
  $$('.msec').forEach(s=>s.hidden=!$$('details',s).some(d=>!d.hidden));$('#mtoc').hidden=w.length>0;$('#mno').hidden=n>0});
const go=()=>{const s=location.hash&&document.getElementById(location.hash.slice(1));if(s&&s.classList.contains('msec')){const y=s.getBoundingClientRect().top+scrollY-76;scrollTo({top:y,behavior:matchMedia('(prefers-reduced-motion:reduce)').matches?'auto':'smooth'})}};
$('#mtoc').addEventListener('click',e=>{const a=e.target.closest('a');if(!a)return;e.preventDefault();history.replaceState(null,'',a.getAttribute('href'));go()});go();
let st=null;addEventListener('beforeprint',()=>{st=D.map(x=>x.d.open);D.forEach(x=>x.d.open=true)});addEventListener('afterprint',()=>{if(st)D.forEach((x,i)=>x.d.open=st[i]);st=null})})();

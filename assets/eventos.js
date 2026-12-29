/* Eventos: la dirección solo se pide cuando hace falta, y el teléfono se llena al elegir un cliente guardado */
(()=>{const d=$('#evento');if(!d)return;const f=$('form',d),m=f.elements.mode,ui=()=>$('.evad',f).hidden=!['domicilio','lugar'].includes(m.value);m.addEventListener('change',ui);f.addEventListener('filled',ui);ui();
const C=new Map((window.EVC||[]).map(c=>[c.name.toLowerCase(),c.phone]));let auto='';f.elements.customer.addEventListener('input',e=>{const p=C.get(e.target.value.trim().toLowerCase()),t=f.elements.phone;if(p&&(!t.value||t.value===auto)){t.value=p;auto=p}})})();

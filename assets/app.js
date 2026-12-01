'use strict';
document.querySelectorAll('form[data-confirm]').forEach(form=>form.addEventListener('submit',event=>{
  if(!window.confirm(form.dataset.confirm))event.preventDefault();
}));
document.querySelectorAll('form.linked').forEach(form=>{
  const subject=form.elements.subject;
  if(!subject)return;
  function filter(){
    for(const name of ['topic','task']){
      const select=form.elements[name];if(!select)continue;
      for(const option of select.options){
        const expected=name==='topic'&&subject.value==='CTB'?'LEX':subject.value;
        const show=!option.dataset.subject||option.dataset.subject===expected;
        option.hidden=!show;option.disabled=!show;
        if(!show&&option.selected)select.value='';
      }
    }
  }
  subject.addEventListener('change',filter);filter();
});
const scores=[...document.querySelectorAll('[data-score]')];
if(scores.length){
  const update=()=>{document.getElementById('mock-total').textContent=scores.reduce((n,e)=>n+(Number(e.value)||0),0)+' / 70';};
  scores.forEach(e=>e.addEventListener('input',update));update();
}
const total=document.querySelector('#study-form [name=total]'),correct=document.querySelector('#study-form [name=correct]');
if(total&&correct){const update=()=>{correct.max=total.value;};total.addEventListener('input',update);update();}
const display=document.getElementById('timer-display');
if(display){
  const key='pcmg-estudos-timer-v1';
  let state={elapsed:0,since:null};
  try{const raw=JSON.parse(localStorage.getItem(key)||'null');if(raw&&Number.isFinite(raw.elapsed)&&raw.elapsed>=0&&(raw.since===null||Number.isFinite(raw.since)))state=raw;}catch{}
  const elapsed=()=>Math.max(0,state.elapsed+(state.since===null?0:Date.now()-state.since));
  const save=()=>{try{localStorage.setItem(key,JSON.stringify(state));}catch{}};
  const start=document.getElementById('timer-start');
  const render=()=>{const s=Math.floor(elapsed()/1000);display.textContent=[Math.floor(s/3600),Math.floor(s/60)%60,s%60].map(n=>String(n).padStart(2,'0')).join(':');start.textContent=state.since===null?'Iniciar':'Pausar';};
  start.addEventListener('click',()=>{if(state.since===null)state.since=Date.now();else{state.elapsed=elapsed();state.since=null;}save();render();});
  document.getElementById('timer-reset').addEventListener('click',()=>{state={elapsed:0,since:null};save();render();});
  document.getElementById('timer-use').addEventListener('click',()=>{state.elapsed=elapsed();state.since=null;save();render();const minutes=document.getElementById('minutes');minutes.value=Math.min(1440,Math.floor(state.elapsed/60000));minutes.focus();});
  window.addEventListener('storage',e=>{if(e.key===key){try{const next=JSON.parse(e.newValue||'null');if(next&&Number.isFinite(next.elapsed)&&next.elapsed>=0&&(next.since===null||Number.isFinite(next.since)))state=next;render();}catch{}}});
  setInterval(render,500);render();
}

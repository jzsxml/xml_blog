import{createBar as e,createOverlay as t,createStage as n,readBest as r,saveBest as i,useGameStyles as a}from"./shell-CKscAe9Z.js";var o=10,s=6e4,c=[`🐹`,`🐰`,`🐻`,`🐼`,`🦊`,`🐨`,`🐸`,`🐵`,`🦄`,`🐷`],l=`
.g-emoji-catcher-grid {
    display: grid;
    width: 100%;
    max-width: 26rem;
    grid-template-columns: repeat(5, 1fr);
    gap: 0.5rem;
}
.g-emoji-catcher-square {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    border: 1px solid var(--color-slate-200);
    border-radius: 0.85rem;
    background: var(--color-white);
    font-size: clamp(1.25rem, 6vw, 1.75rem);
    cursor: pointer;
    transition: background-color 0.1s ease, transform 0.1s ease;
}
.g-emoji-catcher-square:hover {
    background: var(--color-slate-50);
}
.g-emoji-catcher-square.is-target {
    background: var(--color-indigo-50);
    box-shadow: inset 0 0 0 2px #6366f1;
}
.g-emoji-catcher-square.is-miss {
    background: var(--color-rose-50);
}
`,u={id:`emoji-catcher`,name:`接住表情`,desc:`60 秒内在 10 个格子里点中随机出现的表情。`,tags:[`反应`,`鼠标 / 触控`],how:[`开始后表情会每 0.5 秒在 10 个格子里随机亮起一个`,`点中亮起的格子得 1 分，点空不扣分但会记录失误`,`限时 60 秒，结束后显示命中率并记录最高分`],mount(u){a(`emoji-catcher`,l);let d=n(u),f=e([[`score`,`得分`,0],[`left`,`剩余`,`${s/1e3} 秒`],[`best`,`最高分`,r(`emoji-catcher`)]]),p=f.button(`开始`,()=>k(),{primary:!0});d.append(f.element);let m=document.createElement(`div`);m.className=`g-emoji-catcher-grid`,d.append(m);let h=document.createElement(`p`);h.className=`text-sm text-slate-500`,h.textContent=`点「开始」，看到表情就点它所在的格子`,d.append(h);let g=t(d),_=[];for(let e=0;e<o;e++){let t=document.createElement(`button`);t.type=`button`,t.className=`g-emoji-catcher-square`,t.dataset.index=String(e),t.addEventListener(`pointerdown`,()=>O(t)),m.append(t),_.push(t)}let v=!1,y=0,b=0,x=0,S=null,C=null,w=null,T=0,E=()=>{_.forEach(e=>{e.classList.remove(`is-target`,`is-miss`),e.textContent=``}),S=null},D=()=>{if(!v)return;E();let e=Math.floor(Math.random()*o),t=_[e];t.textContent=c[Math.floor(Math.random()*c.length)],t.classList.add(`is-target`),S=e},O=e=>{v&&(Number(e.dataset.index)===S?(y+=1,b+=1,f.set(`score`,y),f.set(`best`,i(`emoji-catcher`,y)),E()):(x+=1,e.classList.add(`is-miss`),window.setTimeout(()=>e.classList.remove(`is-miss`),160)))},k=()=>{window.clearInterval(C),window.clearInterval(w),g.hide(),E(),v=!0,y=0,b=0,x=0,T=Date.now()+s,f.set(`score`,0),f.set(`left`,`${s/1e3} 秒`),h.textContent=`开始了！点中亮起的表情`,p.disabled=!0,p.classList.add(`opacity-50`),p.textContent=`进行中…`,C=window.setInterval(D,500),w=window.setInterval(()=>{let e=Math.max(0,Math.ceil((T-Date.now())/1e3));f.set(`left`,`${e} 秒`),Date.now()>=T&&A()},250)},A=()=>{v=!1,window.clearInterval(C),window.clearInterval(w),E();let e=b+x,t=e===0?0:Math.round(b/e*100),n=i(`emoji-catcher`,y);f.set(`left`,`0 秒`),f.set(`best`,n),p.disabled=!1,p.classList.remove(`opacity-50`),p.textContent=`再来一局`,h.textContent=`本局 ${y} 分，命中率 ${t}%`,g.show({heading:y>=n&&y>0?`刷新最高分 🎉`:`时间到`,message:`得分 ${y}，命中率 ${t}%（失误 ${x} 次），最高分 ${n}。`,label:`再来一局`,onAction:()=>k()})};return()=>{v=!1,window.clearInterval(C),window.clearInterval(w)}}};export{u as default};
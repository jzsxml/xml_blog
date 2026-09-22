import{createBar as e,createOverlay as t,createStage as n,readBest as r,saveBest as i,useGameStyles as a}from"./shell-CKscAe9Z.js";var o=[{emoji:`🐝`,name:`蜜蜂`},{emoji:`🐞`,name:`瓢虫`},{emoji:`🦋`,name:`蝴蝶`},{emoji:`🐜`,name:`蚂蚁`},{emoji:`🦗`,name:`蟋蟀`},{emoji:`🪰`,name:`苍蝇`}],s=19,c=`
.g-insect-catch-field {
    position: relative;
    width: 100%;
    height: 20rem;
    overflow: hidden;
    border-radius: 1rem;
    background: radial-gradient(circle at 30% 20%, #ecfccb, #dcfce7 45%, #e0f2fe);
}
.g-insect-catch-bug {
    position: absolute;
    display: grid;
    place-items: center;
    width: 2.5rem;
    height: 2.5rem;
    border: 0;
    background: none;
    font-size: 1.6rem;
    line-height: 1;
    cursor: pointer;
    transition: transform 0.15s ease;
}
.g-insect-catch-bug:hover {
    transform: scale(1.15);
}
.g-insect-catch-bug.is-caught {
    animation: g-insect-catch-pop 0.4s ease forwards;
}
@keyframes g-insect-catch-pop {
    to { transform: scale(1.9) rotate(30deg); opacity: 0; }
}
.g-insect-catch-pick {
    display: grid;
    place-items: center;
    gap: 0.15rem;
    border-radius: 0.9rem;
    background: var(--color-slate-100);
    padding: 0.5rem;
    font-size: 1.5rem;
    cursor: pointer;
}
.g-insect-catch-pick small {
    font-size: 0.65rem;
    color: var(--color-slate-500);
}
.g-insect-catch-pick.is-picked {
    background: var(--color-indigo-50);
    box-shadow: inset 0 0 0 2px #6366f1;
}
`,l={id:`insect-catch`,name:`捉虫子`,desc:`选一种虫子，在草地上点中它们，分数越高越好。`,tags:[`反应`,`鼠标 / 触控`],how:[`先从六种虫子里选一种，然后开始游戏`,`点中虫子得 1 分，同时会再补 2 只虫子（分别在 1 秒和 1.5 秒后出现）`,`计时器会一直累加，累计超过 19 分就通关，可随时暂停或重开`],mount(l){a(`insect-catch`,c);let u=n(l),d=e([[`score`,`得分`,0],[`time`,`用时`,`0 秒`],[`best`,`最高分`,r(`insect-catch`)]]),f=d.button(`暂停`,()=>M());d.button(`重新开始`,()=>A(`已重新开始，选一种虫子继续`),{primary:!0}),u.append(d.element);let p=document.createElement(`div`);p.className=`grid w-full max-w-md grid-cols-3 gap-2 sm:grid-cols-6`,u.append(p);let m=document.createElement(`div`);m.className=`g-insect-catch-field`,u.append(m);let h=document.createElement(`p`);h.className=`text-sm text-slate-500`,h.textContent=`选一种虫子开始`,u.append(h);let g=t(u),_=o[0],v=0,y=0,b=!1,x=!1,S=null,C=[],w=new Set,T=o.map(e=>{let t=document.createElement(`button`);t.type=`button`,t.className=`g-insect-catch-pick`,t.dataset.insect=e.name;let n=document.createElement(`span`);n.textContent=e.emoji;let r=document.createElement(`small`);return r.textContent=e.name,t.append(n,r),t.addEventListener(`click`,()=>j(e)),p.append(t),t}),E=()=>{let e=m.clientWidth||320,t=m.clientHeight||320;return{x:Math.random()*Math.max(1,e-80)+20,y:Math.random()*Math.max(1,t-80)+20}},D=()=>{if(!b||x||w.size>24)return;let{x:e,y:t}=E(),n=document.createElement(`button`);n.type=`button`,n.className=`g-insect-catch-bug`,n.textContent=_.emoji,n.style.left=`${e}px`,n.style.top=`${t}px`,n.style.transform=`rotate(${Math.round(Math.random()*60-30)}deg)`,n.addEventListener(`click`,()=>k(n)),m.append(n),w.add(n)},O=()=>{C.push(window.setTimeout(D,1e3)),C.push(window.setTimeout(D,1500))},k=e=>{if(!(!b||x||e.classList.contains(`is-caught`))){if(v+=1,d.set(`score`,v),d.set(`best`,i(`insect-catch`,v)),e.classList.add(`is-caught`),w.delete(e),window.setTimeout(()=>e.remove(),400),v>s){g.show({heading:`抓得够多了 🎉`,message:`你抓到 ${v} 只虫子，用时 ${y} 秒。`,label:`再玩一局`,onAction:()=>j(_)});return}h.textContent=`已抓到 ${v} 只${_.name}`,O()}},A=e=>{b=!1,x=!1,f.textContent=`暂停`,window.clearInterval(S),S=null,C.forEach(e=>window.clearTimeout(e)),C=[],w.forEach(e=>e.remove()),w.clear(),h.textContent=e},j=e=>{_=e,T.forEach(t=>{t.classList.toggle(`is-picked`,t.dataset.insect===e.name)}),A(``),v=0,y=0,b=!0,x=!1,f.textContent=`暂停`,d.set(`score`,0),d.set(`time`,`0 秒`),g.hide(),h.textContent=`开始抓${e.name}吧！`,C.push(window.setTimeout(D,1e3)),S=window.setInterval(()=>{x||(y+=1,d.set(`time`,`${y} 秒`))},1e3)},M=()=>{b&&(x=!x,f.textContent=x?`继续`:`暂停`,h.textContent=x?`已暂停，点「继续」恢复`:`继续抓${_.name}`)};return()=>{b=!1,window.clearInterval(S),C.forEach(e=>window.clearTimeout(e))}}};export{l as default};
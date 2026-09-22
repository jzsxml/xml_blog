import{createBar as e,createStage as t,useGameStyles as n}from"./shell-CKscAe9Z.js";var r=[{id:`rock`,label:`石头`,emoji:`✊`,beats:`scissor`},{id:`paper`,label:`布`,emoji:`✋`,beats:`rock`},{id:`scissor`,label:`剪刀`,emoji:`✌️`,beats:`paper`}],i=`
.g-rps-choice {
    display: grid;
    place-items: center;
    gap: 0.25rem;
    aspect-ratio: 1 / 1;
    border-radius: 1rem;
    background: var(--color-slate-100);
    font-size: clamp(2rem, 9vw, 2.75rem);
    cursor: pointer;
    transition: background-color 0.15s ease, transform 0.1s ease;
}
.g-rps-choice:hover {
    background: var(--color-slate-200);
}
.g-rps-choice:active {
    transform: scale(0.95);
}
.g-rps-choice.is-picked {
    background: var(--color-indigo-50);
    box-shadow: inset 0 0 0 2px #6366f1;
}
.g-rps-choice small {
    font-size: 0.7rem;
    color: var(--color-slate-500);
}
.g-rps-hand {
    display: grid;
    place-items: center;
    gap: 0.25rem;
    border-radius: 1rem;
    background: var(--color-slate-50);
    padding: 0.75rem;
}
.g-rps-hand span {
    font-size: clamp(2rem, 10vw, 3rem);
    line-height: 1;
}
.g-rps-hand small {
    font-size: 0.7rem;
    color: var(--color-slate-400);
}
`,a={id:`rock-paper-scissors`,name:`石头剪刀布`,desc:`和电脑猜拳，石头赢剪刀、剪刀赢布、布赢石头。`,tags:[`手速`,`鼠标 / 触控`],how:[`点石头 ✊、布 ✋ 或剪刀 ✌️ 出招，电脑同时随机出手`,`三种胜负关系判定与原文一致：石头 > 剪刀 > 布 > 石头，同拳算平局`,`双方比分一直累计，可点「重置比分」重新开始`],mount(a){n(`rock-paper-scissors`,i);let o=t(a),s=e([[`user`,`你的得分`,0],[`computer`,`电脑得分`,0],[`rounds`,`回合数`,0]]);s.button(`重置比分`,()=>b(),{primary:!0}),o.append(s.element);let c=document.createElement(`div`);c.className=`grid w-full max-w-md grid-cols-2 gap-3`,o.append(c);let l=e=>{let t=document.createElement(`div`);t.className=`g-rps-hand`;let n=document.createElement(`span`);n.textContent=`❔`;let r=document.createElement(`small`);return r.textContent=e,t.append(n,r),{box:t,emoji:n}},u=l(`你出`),d=l(`电脑出`);c.append(u.box,d.box);let f=document.createElement(`p`);f.className=`text-sm font-medium text-slate-600`,f.textContent=`选一个手势开始吧`,o.append(f);let p=document.createElement(`div`);p.className=`grid w-full max-w-md grid-cols-3 gap-3`,o.append(p);let m=0,h=0,g=0,_=r.map(e=>{let t=document.createElement(`button`);t.type=`button`,t.className=`g-rps-choice`,t.dataset.choice=e.id;let n=document.createElement(`span`);n.textContent=e.emoji;let r=document.createElement(`small`);return r.textContent=e.label,t.append(n,r),t.addEventListener(`click`,()=>y(e)),p.append(t),t}),v=()=>r[Math.floor(Math.random()*r.length)],y=e=>{let t=v();_.forEach(t=>{t.classList.toggle(`is-picked`,t.dataset.choice===e.id)}),u.emoji.textContent=e.emoji,d.emoji.textContent=t.emoji,g+=1,e.id===t.id?f.textContent=`都是${e.label}，平局`:e.beats===t.id?(m+=1,f.textContent=`你赢了：${e.label} 胜过 ${t.label}`):(h+=1,f.textContent=`你输了：${t.label} 胜过 ${e.label}`),s.set(`user`,m),s.set(`computer`,h),s.set(`rounds`,g)},b=()=>{m=0,h=0,g=0,u.emoji.textContent=`❔`,d.emoji.textContent=`❔`,f.textContent=`比分已重置，选一个手势继续`,_.forEach(e=>e.classList.remove(`is-picked`)),s.set(`user`,0),s.set(`computer`,0),s.set(`rounds`,0)};return()=>{}}};export{a as default};
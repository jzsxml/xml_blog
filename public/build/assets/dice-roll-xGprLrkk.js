import{createBar as e,createStage as t,useGameStyles as n}from"./shell-CKscAe9Z.js";var r=[`⚀`,`⚁`,`⚂`,`⚃`,`⚄`,`⚅`],i=1e3,a=24,o=`
.g-dice-roll-face {
    line-height: 1;
    font-size: clamp(4.5rem, 26vw, 8rem);
    color: #4f46e5;
    transition: transform 0.15s ease, color 0.15s ease;
}
.g-dice-roll-face.is-rolling {
    animation: g-dice-roll-shake 0.35s linear infinite;
    color: #94a3b8;
}
@keyframes g-dice-roll-shake {
    0% { transform: translateY(0) rotate(-8deg); }
    50% { transform: translateY(-10px) rotate(8deg); }
    100% { transform: translateY(0) rotate(-8deg); }
}
.g-dice-roll-count {
    display: flex;
    flex: 1 1 auto;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.75rem;
    color: var(--color-slate-500);
}
.g-dice-roll-track {
    position: relative;
    flex: 1 1 auto;
    height: 0.45rem;
    overflow: hidden;
    border-radius: 9999px;
    background: var(--color-slate-200);
}
.g-dice-roll-fill {
    position: absolute;
    inset: 0 auto 0 0;
    border-radius: 9999px;
    background: #6366f1;
    transition: width 0.2s ease;
}
.g-dice-roll-item {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 0.75rem;
    border-radius: 0.75rem;
    background: var(--color-slate-50);
    padding: 0.35rem 0.7rem;
    font-size: 0.8rem;
    color: var(--color-slate-500);
}
`,s={id:`dice-roll`,name:`掷骰子`,desc:`点一下掷出 1-6 点，自动统计各点数出现次数与平均点。`,tags:[`概率`,`鼠标 / 触控`],how:[`点「掷骰子」，骰子会摇晃约 1 秒后落点，结果取 1-6 均匀随机`,`下方实时统计每个点数出现的次数、累计总和与平均点`,`历史记录保留最近 24 次，可点「清空记录」重新开始统计`],mount(s){n(`dice-roll`,o);let c=t(s),l=e([[`rolls`,`掷出次数`,0],[`total`,`点数总和`,0],[`avg`,`平均点`,`—`]]),u=l.button(`掷骰子`,()=>E(),{primary:!0});l.button(`清空记录`,()=>D()),c.append(l.element);let d=document.createElement(`div`);d.className=`g-dice-roll-face grid w-full place-items-center rounded-2xl bg-slate-100 py-8`,d.textContent=r[0],c.append(d);let f=document.createElement(`div`);f.className=`grid w-full gap-3 sm:grid-cols-2`,c.append(f);let p=document.createElement(`div`);p.className=`space-y-1.5 rounded-2xl bg-slate-50 p-3`,f.append(p);let m=[0,0,0,0,0,0,0],h=[];for(let e=1;e<=6;e++){let t=document.createElement(`div`);t.className=`g-dice-roll-count`;let n=document.createElement(`span`);n.className=`w-10 shrink-0 font-mono`,n.textContent=`${e} 点`;let r=document.createElement(`span`);r.className=`g-dice-roll-track`;let i=document.createElement(`span`);i.className=`g-dice-roll-fill`,i.style.width=`0%`,r.append(i);let a=document.createElement(`span`);a.className=`w-8 shrink-0 text-right font-mono`,a.textContent=`0`,t.append(n,r,a),p.append(t),h.push({fill:i,value:a})}let g=document.createElement(`div`);g.className=`space-y-1.5 rounded-2xl bg-slate-50 p-3`;let _=document.createElement(`p`);_.className=`text-xs text-slate-400`,_.textContent=`还没有掷过，试试手气。`;let v=document.createElement(`div`);v.className=`space-y-1.5`,g.append(_,v),f.append(g);let y=0,b=0,x=!1,S=null,C=[],w=()=>{let e=Math.max(1,...m);h.forEach((t,n)=>{t.fill.style.width=`${Math.round(m[n+1]/e*100)}%`,t.value.textContent=String(m[n+1])}),l.set(`rolls`,y),l.set(`total`,b),l.set(`avg`,y===0?`—`:(b/y).toFixed(2))},T=e=>{let t=document.createElement(`div`);t.className=`g-dice-roll-item`;let n=document.createElement(`span`);n.textContent=`第 ${y} 次`;let i=document.createElement(`span`);for(i.className=`font-mono text-base text-indigo-600`,i.textContent=r[e-1],t.append(n,i),v.prepend(t),C.unshift(t),_.classList.toggle(`hidden`,C.length>0);C.length>a;)C.pop()?.remove()},E=()=>{x||(x=!0,u.disabled=!0,u.classList.add(`opacity-50`),d.classList.add(`is-rolling`),S=window.setTimeout(()=>{x=!1,S=null,u.disabled=!1,u.classList.remove(`opacity-50`),d.classList.remove(`is-rolling`);let e=Math.floor(Math.random()*6)+1;d.textContent=r[e-1],y+=1,b+=e,m[e]+=1,w(),T(e)},i))},D=()=>{window.clearTimeout(S),S=null,x=!1,u.disabled=!1,u.classList.remove(`opacity-50`),d.classList.remove(`is-rolling`),d.textContent=r[0],y=0,b=0;for(let e=1;e<=6;e++)m[e]=0;C.splice(0).forEach(e=>e.remove()),_.classList.remove(`hidden`),w()};return w(),()=>{window.clearTimeout(S)}}};export{s as default};
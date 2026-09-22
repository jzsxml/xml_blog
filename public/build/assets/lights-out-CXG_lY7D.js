import{createBar as e,createOverlay as t,createStage as n,readBest as r,saveBest as i,useGameStyles as a}from"./shell-CKscAe9Z.js";var o={3:{label:`简单 3×3`},5:{label:`中等 5×5`},7:{label:`困难 7×7`}},s=[[0,0],[-1,0],[1,0],[0,-1],[0,1]],c=`
.g-lights-out-board {
    display: grid;
    gap: 0.4rem;
    width: 100%;
    max-width: 22rem;
}
.g-lights-out-cell {
    aspect-ratio: 1 / 1;
    border: 1px solid var(--color-slate-300);
    border-radius: 0.7rem;
    background: var(--color-slate-200);
    cursor: pointer;
    transition: background-color 0.15s ease, box-shadow 0.15s ease, transform 0.1s ease;
}
.g-lights-out-cell.is-on {
    background: #fbbf24;
    box-shadow: 0 0 12px rgb(251 191 36 / 0.6);
    border-color: #f59e0b;
}
.g-lights-out-cell:active {
    transform: scale(0.95);
}
`,l={id:`lights-out`,name:`关灯游戏`,desc:`点一格会翻转它和上下左右的灯，把所有灯关掉即获胜。`,tags:[`解谜`,`鼠标 / 触控`],how:[`棋盘上亮起的方块代表「开着的灯」，点一下会翻转它自己和上下左右相邻的灯`,`目标是把所有灯都熄灭，步数越少成绩越好`,`可选 3×3、5×5、7×7 三档难度，题目一定是可解的（由随机按亮反推得到）`],mount(l){a(`lights-out`,c);let u=n(l),d=e([[`moves`,`步数`,0],[`best`,`最少步数`,r(`lights-out:5`)||`—`]]),f=document.createElement(`select`);f.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(o).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,f.append(n)}),f.value=`5`,d.actions.append(f),d.button(`重新开局`,()=>T(),{primary:!0}),u.append(d.element);let p=document.createElement(`div`);p.className=`g-lights-out-board`,u.append(p);let m=document.createElement(`p`);m.className=`text-sm text-slate-500`,m.textContent=`点亮着的方块，把它们全部关掉`,u.append(m);let h=t(u),g=5,_=[],v=0,y=!1,b=e=>Array.from({length:e},()=>Array(e).fill(0)),x=(e,t,n)=>{s.forEach(([r,i])=>{let a=t+r,o=n+i;a>=0&&a<e.length&&o>=0&&o<e.length&&(e[a][o]^=1)})},S=e=>{let t=b(e),n=e*e+Math.floor(Math.random()*e*2);for(let r=0;r<n;r++)x(t,Math.floor(Math.random()*e),Math.floor(Math.random()*e));return t.every(e=>e.every(e=>e===0))&&x(t,0,0),t},C=()=>{d.set(`moves`,v),p.replaceChildren();for(let e=0;e<g;e++)for(let t=0;t<g;t++){let n=document.createElement(`button`);n.type=`button`,n.className=`g-lights-out-cell${_[e][t]?` is-on`:``}`,n.setAttribute(`aria-label`,`第 ${e+1} 行第 ${t+1} 列`),n.addEventListener(`click`,()=>w(e,t)),p.append(n)}},w=(e,t)=>{if(!y&&(x(_,e,t),v+=1,C(),_.every(e=>e.every(e=>e===0)))){y=!0;let e=i(`lights-out:${g}`,v);d.set(`best`,e),m.textContent=`全部关灯完成！`,h.show({heading:`全部关灯 🎉`,message:`用了 ${v} 步，${o[g].label} 的最少步数记录是 ${e} 步。`,label:`再来一局`,onAction:()=>T()})}},T=()=>{g=Number(f.value)||5,_=S(g),v=0,y=!1,p.style.gridTemplateColumns=`repeat(${g}, minmax(0, 1fr))`,d.set(`best`,r(`lights-out:${g}`)||`—`),m.textContent=`${o[g].label}：点亮着的方块，把它们全部关掉`,h.hide(),C()};return f.addEventListener(`change`,()=>T()),T(),()=>{}}};export{l as default};
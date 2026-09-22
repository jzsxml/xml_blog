import{createBar as e,createOverlay as t,createStage as n,readBest as r,saveBest as i,useGameStyles as a}from"./shell-CKscAe9Z.js";var o={3:{label:`简单 3×3`,shuffle:300},4:{label:`中等 4×4`,shuffle:800},5:{label:`困难 5×5`,shuffle:1500}},s=`
.g-sliding-puzzle-board {
    display: grid;
    gap: 0.35rem;
    width: 100%;
    max-width: 24rem;
}
.g-sliding-puzzle-tile {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    border: 0;
    border-radius: 0.7rem;
    background: linear-gradient(145deg, #6366f1, #8b5cf6);
    font-size: clamp(0.95rem, 4vw, 1.4rem);
    font-weight: 700;
    color: #fff;
    cursor: pointer;
    box-shadow: 0 3px 8px rgb(79 70 229 / 0.25);
    transition: transform 0.1s ease;
}
.g-sliding-puzzle-tile:active {
    transform: scale(0.95);
}
.g-sliding-puzzle-tile.is-empty {
    background: var(--color-slate-100);
    box-shadow: none;
    cursor: default;
}
.g-sliding-puzzle-tile.is-right {
    background: linear-gradient(145deg, #10b981, #059669);
}
`,c={id:`sliding-puzzle`,name:`数字华容道`,desc:`滑动方块把数字按顺序排好，右下角留空。`,tags:[`解谜`,`鼠标 / 触控`],how:[`点与空格相邻的方块即可把它滑进空格，只有相邻的方块能移动`,`把数字按 1、2、3…的顺序排好（右下角为空格）即获胜`,`三档难度 3×3 / 4×4 / 5×5，打乱方式是对已复原的局面做随机合法移动，所以一定可解`],mount(c){a(`sliding-puzzle`,s);let l=n(c),u=e([[`moves`,`步数`,0],[`best`,`最少步数`,r(`sliding-puzzle:4`)||`—`]]),d=document.createElement(`select`);d.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(o).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,d.append(n)}),d.value=`4`,u.actions.append(d),u.button(`重新打乱`,()=>E(),{primary:!0}),l.append(u.element);let f=document.createElement(`div`);f.className=`g-sliding-puzzle-board`,l.append(f);let p=document.createElement(`p`);p.className=`text-sm text-slate-500`,p.textContent=`点空格旁边的方块开始滑动`,l.append(p);let m=t(l),h=4,g=[],_=0,v=0,y=!1,b=e=>{let t=Math.floor(e/h),n=e%h,r=[];return t>0&&r.push(e-h),t<h-1&&r.push(e+h),n>0&&r.push(e-1),n<h-1&&r.push(e+1),r},x=()=>{let e=h*h,t=[];for(let n=1;n<e;n++)t.push(n);t.push(0);let n=e-1,r=o[h].shuffle;for(let e=0;e<r;e++){let e=S(h,n),r=e[Math.floor(Math.random()*e.length)];[t[n],t[r]]=[t[r],t[n]],n=r}return{grid:t,emptyIndex:n}},S=(e,t)=>{let n=Math.floor(t/e),r=t%e,i=[];return n>0&&i.push(t-e),n<e-1&&i.push(t+e),r>0&&i.push(t-1),r<e-1&&i.push(t+1),i},C=()=>{for(let e=0;e<g.length-1;e++)if(g[e]!==e+1)return!1;return g[g.length-1]===0},w=()=>{u.set(`moves`,v),f.replaceChildren(),g.forEach((e,t)=>{let n=document.createElement(`button`);n.type=`button`,n.className=`g-sliding-puzzle-tile${e===0?` is-empty`:``}${e===t+1?` is-right`:``}`,n.textContent=e===0?``:String(e),n.disabled=e===0,e!==0&&n.addEventListener(`click`,()=>T(t)),f.append(n)})},T=e=>{if(!y&&b(_).includes(e)&&([g[_],g[e]]=[g[e],g[_]],_=e,v+=1,v%8==0||C()?w():(u.set(`moves`,v),[...f.children].forEach((e,t)=>{let n=g[t];e.className=`g-sliding-puzzle-tile${n===0?` is-empty`:``}${n===t+1?` is-right`:``}`,e.textContent=n===0?``:String(n)})),C())){y=!0;let e=`sliding-puzzle:${h}`,t=r(e),n=t===0||v<t;i(e,v),u.set(`best`,n?v:t),p.textContent=`复原完成，用了 ${v} 步`,m.show({heading:`复原完成 🎉`,message:n?`用了 ${v} 步，刷新了最少步数记录！`:`用了 ${v} 步，最少步数记录是 ${t} 步。`,label:`再来一局`,onAction:()=>E()})}},E=()=>{h=Number(d.value)||4;let e=x();g=e.grid,_=e.emptyIndex,v=0,y=!1,f.style.gridTemplateColumns=`repeat(${h}, minmax(0, 1fr))`,u.set(`best`,r(`sliding-puzzle:${h}`)||`—`),p.textContent=`${o[h].label}：把数字按顺序排好，右下角留空`,m.hide(),w()};return d.addEventListener(`change`,()=>E()),E(),()=>{}}};export{c as default};
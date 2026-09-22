import{createBar as e,createOverlay as t,createStage as n,readBest as r,saveBest as i,useGameStyles as a}from"./shell-CKscAe9Z.js";var o=8,s=100,c=120,l=[{color:`#ef4444`,face:`🍓`},{color:`#3b82f6`,face:`🫐`},{color:`#22c55e`,face:`🍏`},{color:`#eab308`,face:`🍋`},{color:`#f97316`,face:`🍊`},{color:`#a855f7`,face:`🍇`}],u=`
.g-candy-crush-board {
    display: grid;
    width: 100%;
    max-width: 26rem;
    aspect-ratio: 1 / 1;
    grid-template-columns: repeat(8, minmax(0, 1fr));
    gap: 3px;
    border-radius: 1rem;
    background: var(--color-slate-200);
    padding: 4px;
    touch-action: manipulation;
}
.g-candy-crush-cell {
    display: grid;
    place-items: center;
    border: 0;
    border-radius: 0.5rem;
    font-size: clamp(0.8rem, 3.4vw, 1.15rem);
    cursor: pointer;
    transition: transform 0.1s ease, box-shadow 0.15s ease;
}
.g-candy-crush-cell.is-picked {
    box-shadow: 0 0 0 3px #6366f1;
    transform: scale(0.94);
}
.g-candy-crush-cell.is-empty {
    background: var(--color-slate-100);
    cursor: default;
}
`,d={id:`candy-crush`,name:`消消乐`,desc:`交换相邻糖果组成三连或四连来消除得分。`,tags:[`消除`,`鼠标 / 触控`],how:[`点一个糖果再点它上下左右相邻的糖果即可交换，只有相邻两格能换`,`连成三个一线得 3 分、四个一线得 4 分，消除后上方糖果会掉落补充`,`可选无尽模式或 120 秒限时模式，限时结束会结算得分并记录最高分`],mount(d){a(`candy-crush`,u);let f=n(d),p=e([[`score`,`得分`,0],[`time`,`剩余时间`,`无尽模式`],[`best`,`最高分`,r(`candy-crush`)]]),m=document.createElement(`select`);m.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,[[`endless`,`无尽模式`],[`timed`,`限时 120 秒`]].forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t,m.append(n)}),p.actions.append(m),p.button(`重新开始`,()=>L(),{primary:!0}),f.append(p.element);let h=document.createElement(`div`);h.className=`g-candy-crush-board`,f.append(h);let g=document.createElement(`p`);g.className=`text-sm text-slate-500`,g.textContent=`点两个相邻的糖果交换位置`,f.append(g);let _=t(f),v=[],y=[],b=null,x=0,S=0,C=null,w=null,T=!1,E=`endless`,D=()=>Math.floor(Math.random()*l.length),O=e=>{let t=v[e],n=y[e];if(n==null){t.textContent=``,t.classList.add(`is-empty`),t.style.backgroundColor=``;return}t.classList.remove(`is-empty`),t.style.backgroundColor=l[n].color,t.textContent=l[n].face},k=()=>{h.replaceChildren(),v.length=0,y=Array(64).fill(0).map(()=>D());for(let e=0;e<64;e++){let t=document.createElement(`button`);t.type=`button`,t.className=`g-candy-crush-cell`,t.addEventListener(`click`,()=>j(e)),h.append(t),v.push(t),O(e)}},A=()=>{p.set(`score`,x),p.set(`best`,Math.max(r(`candy-crush`),x)),p.set(`time`,E===`timed`?`${S} 秒`:`无尽模式`)},j=e=>{if(!T)return;if(b===null){b=e,v[e].classList.add(`is-picked`);return}if(b===e){v[e].classList.remove(`is-picked`),b=null;return}let t=Math.floor(b/o),n=b%o,r=Math.floor(e/o),i=e%o,a=Math.abs(t-r)+Math.abs(n-i)===1;if(v[b].classList.remove(`is-picked`),!a){b=e,v[e].classList.add(`is-picked`);return}let s=b;b=null,[y[s],y[e]]=[y[e],y[s]],O(s),O(e),g.textContent=`已交换，等待消除结算…`},M=e=>{e.forEach(e=>{y[e]=null,O(e)})},N=()=>{let e=!1;for(let t=0;t<61;t++){if(t%o>=5)continue;let n=[t,t+1,t+2,t+3],r=y[n[0]];r!==null&&n.every(e=>y[e]===r)&&(x+=4,M(n),e=!0)}for(let t=0;t<40;t++){let n=[t,t+o,t+16,t+24],r=y[n[0]];r!==null&&n.every(e=>y[e]===r)&&(x+=4,M(n),e=!0)}for(let t=0;t<62;t++){if(t%o>=6)continue;let n=[t,t+1,t+2],r=y[n[0]];r!==null&&n.every(e=>y[e]===r)&&(x+=3,M(n),e=!0)}for(let t=0;t<48;t++){let n=[t,t+o,t+16],r=y[n[0]];r!==null&&n.every(e=>y[e]===r)&&(x+=3,M(n),e=!0)}return e},P=()=>{for(let e=0;e<o;e++)y[e]===null&&(y[e]=D(),O(e));for(let e=0;e<56;e++)y[e+o]===null&&y[e]!==null&&(y[e+o]=y[e],y[e]=null,O(e+o),O(e))},F=()=>{T&&(N()&&(A(),g.textContent=`消除成功！`),P())},I=e=>{T=!1,window.clearInterval(C),window.clearInterval(w),C=null,w=null,b=null;let t=i(`candy-crush`,x);A(),_.show({heading:e===`time`?`时间到`:`本局结束`,message:`得分 ${x}，最高分 ${t}。`,label:`再来一局`,onAction:()=>L()})},L=()=>{window.clearInterval(C),window.clearInterval(w),E=m.value,x=0,b=null,T=!0,S=E===`timed`?c:0,_.hide(),k(),A(),g.textContent=E===`timed`?`限时 120 秒，尽量多消几组`:`点两个相邻的糖果交换位置`,C=window.setInterval(F,s),E===`timed`&&(w=window.setInterval(()=>{--S,A(),S<=0&&I(`time`)},1e3))};return m.addEventListener(`change`,()=>L()),L(),()=>{T=!1,window.clearInterval(C),window.clearInterval(w)}}};export{d as default};
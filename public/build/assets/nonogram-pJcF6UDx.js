import{createBar as e,createOverlay as t,createStage as n,useGameStyles as r}from"./shell-CKscAe9Z.js";var i=0,a=1,o=2,s={easy:{size:5,hint:!0,label:`简单 5×5`},medium:{size:10,hint:!1,label:`中等 10×10`},hard:{size:15,hint:!1,label:`困难 15×15`}},c={easy:[[`01010`,`11111`,`11111`,`01110`,`00100`],[`00100`,`00100`,`11111`,`00100`,`00100`],[`11111`,`10001`,`10101`,`10001`,`11111`],[`00100`,`01110`,`11111`,`00100`,`00100`]],medium:[[`0000110000`,`0001111000`,`0011111100`,`0111111110`,`1111111111`,`1100110011`,`1100110011`,`1111111111`,`1111001111`,`1111001111`],[`0000110000`,`0001111000`,`0011111100`,`0001111000`,`0011111100`,`0111111110`,`0011111100`,`0000110000`,`0000110000`,`0001111000`],[`1000000001`,`1100000011`,`0111111110`,`0101111010`,`0111111110`,`0110110110`,`0111001110`,`0011111100`,`0001001000`,`0011001100`],[`0000110000`,`0001001000`,`0000110000`,`0000110000`,`0000110000`,`1000110001`,`1100110011`,`0110110110`,`0011111100`,`0001111000`]],hard:[[`000000010000000`,`000000110000000`,`000001110000000`,`000011110000000`,`000111110000000`,`001111110000000`,`011111110000000`,`111111110000000`,`000000010000000`,`000000010000000`,`011111111111110`,`111111111111111`,`011111111111110`,`001111111111100`,`000000000000000`],[`000000111000000`,`000001111100000`,`000011111110000`,`000111011111000`,`001111111111100`,`011111111111110`,`111111111111101`,`111111111111001`,`011111111111110`,`001111111111100`,`000111111111000`,`000011111110000`,`000001111100000`,`000000111000000`,`000000010000000`],[`101000000000101`,`111000000000111`,`111111111111111`,`111111111111111`,`100110010011001`,`100110010011001`,`111111111111111`,`111111111111111`,`110011111110011`,`110011111110011`,`111111111111111`,`111110000011111`,`111110000011111`,`111110000011111`,`111111111111111`],[`000011111110000`,`000111111111000`,`001111111111100`,`011100111001110`,`111100111001111`,`111111111111111`,`111111111111111`,`111111111111111`,`111000000000111`,`111100000001111`,`111110000011111`,`011111111111110`,`001111111111100`,`000111111111000`,`000011111110000`]]},l=`
.g-nonogram-layout {
    display: grid;
    gap: 2px;
    width: 100%;
    max-width: 30rem;
    align-items: end;
}
.g-nonogram-clue {
    display: flex;
    gap: 0.3rem;
    align-items: center;
    justify-content: flex-end;
    font-size: 0.7rem;
    font-weight: 600;
    color: var(--color-slate-500);
}
.g-nonogram-clue.is-col {
    flex-direction: column;
    justify-content: flex-end;
    min-height: 3.5rem;
}
.g-nonogram-clue.is-done {
    color: var(--color-slate-300);
}
.g-nonogram-clue span.is-hit {
    color: #4f46e5;
}
.g-nonogram-cell {
    display: grid;
    place-items: center;
    aspect-ratio: 1 / 1;
    border: 0;
    border-radius: 2px;
    background: var(--color-slate-100);
    font-size: 0.75rem;
    color: var(--color-slate-400);
    cursor: pointer;
    user-select: none;
}
.g-nonogram-cell.is-fill {
    background: #4338ca;
}
.g-nonogram-cell.is-mark {
    background: var(--color-slate-200);
}
.g-nonogram-cell.is-hint {
    animation: g-nonogram-hint 0.6s ease;
}
@keyframes g-nonogram-hint {
    0% { box-shadow: 0 0 0 0 rgb(99 102 241 / 0.9); }
    100% { box-shadow: 0 0 0 12px rgb(99 102 241 / 0); }
}
`,u={id:`nonogram`,name:`数织`,desc:`根据行列数字涂黑格子，最终拼出隐藏的图案。`,tags:[`解谜`,`鼠标 / 触控`],how:[`每行、每列左侧与上方的数字表示该行 / 列中连续涂黑块的长度，按顺序对应`,`左键（触屏点按）涂黑格子，右键（触屏长按）标记为 ✕ 表示确定不涂`,`涂黑数量与答案完全一致即通关；简单难度可以用「提示」自动补一格正确答案`],mount(u){r(`nonogram`,l);let d=n(u),f=e([[`level`,`难度`,s.easy.label],[`progress`,`涂黑进度`,`0 / 0`],[`time`,`用时`,`0:00`]]),p=document.createElement(`select`);p.className=`rounded-lg border border-slate-200 bg-white px-2 py-1.5 text-xs text-slate-600`,Object.entries(s).forEach(([e,t])=>{let n=document.createElement(`option`);n.value=e,n.textContent=t.label,p.append(n)}),f.actions.append(p);let m=f.button(`提示`,()=>W());f.button(`换一题`,()=>q(),{primary:!0}),d.append(f.element);let h=document.createElement(`div`);h.className=`g-nonogram-layout`,d.append(h);let g=document.createElement(`p`);g.className=`text-sm text-slate-500`,g.textContent=`左键涂黑，右键 / 长按标 ✕`,d.append(g);let _=t(d),v=`easy`,y=s.easy,b=5,x=[],S=[],C=[],w=[],T=!1,E=0,D=null,O=null,k=`0:00`,A={easy:[],medium:[],hard:[]},j=[],M=e=>{let t=[],n=0;return e.forEach(e=>{e===1?n+=1:n>0&&(t.push(n),n=0)}),n>0&&t.push(n),t.length===0?[0]:t},N=()=>{C=x.map(e=>M(e)),w=[];for(let e=0;e<b;e++)w.push(M(x.map(t=>t[e])))},P=()=>x.flat().filter(e=>e===1).length,F=()=>S.flat().filter(e=>e===a).length,I=(e,t)=>M(t.map(e=>+(e===a))).join(`,`)===e.join(`,`),L=()=>{h.querySelectorAll(`[data-clue]`).forEach(e=>{let t=e.dataset.clue,n=Number(e.dataset.index);if(t===`row`)e.classList.toggle(`is-done`,I(C[n],S[n]));else{let t=S.map(e=>e[n]);e.classList.toggle(`is-done`,I(w[n],t))}})},R=(e,t)=>{let n=S[e][t],r=j[e*b+t];r.textContent=n===o?`✕`:``,r.classList.toggle(`is-fill`,n===a),r.classList.toggle(`is-mark`,n===o),r.setAttribute(`aria-label`,`${e+1} 行 ${t+1} 列`)},z=()=>{let e=P(),t=F();return f.set(`progress`,`${t} / ${e}`),{filled:t,target:e}},B=()=>{let{filled:e,target:t}=z();if(e===t){if(!x.every((e,t)=>e.every((e,n)=>e===1==(S[t][n]===a)))){g.textContent=`涂黑数量和答案一样，但位置不对，再检查一下提示数字`,g.className=`text-sm text-amber-600`;return}T=!0,window.clearInterval(D),D=null,g.className=`text-sm text-emerald-600`,g.textContent=`图案完成！`,_.show({heading:`图案浮现 🎉`,message:`${y.label} 完成，用时 ${k}。`,label:`换一题`,onAction:()=>q()})}},V=(e,t,n)=>{T||(S[e][t]=n,R(e,t),L(),z())},H=(e,t)=>{let n=S[e][t];V(e,t,n===a?i:a),B()},U=(e,t)=>{let n=S[e][t];V(e,t,n===o?i:o)},W=()=>{if(T||!y.hint)return;let e=[];if(x.forEach((t,n)=>t.forEach((t,r)=>{t===1&&S[n][r]!==a&&e.push([n,r])})),e.length===0){g.textContent=`已经没有需要补的格子了`;return}let[t,n]=e[Math.floor(Math.random()*e.length)],r=j[t*b+n];r.classList.add(`is-hint`),window.setTimeout(()=>r.classList.remove(`is-hint`),700),V(t,n,a),B()},G=()=>{Math.max(...C.map(e=>e.length));let e=Math.max(...w.map(e=>e.length));h.style.gridTemplateColumns=`minmax(3rem, auto) repeat(${b}, minmax(0, 1fr))`,h.replaceChildren();let t=document.createElement(`div`);h.append(t),w.forEach((t,n)=>{let r=document.createElement(`div`);r.className=`g-nonogram-clue is-col`,r.dataset.clue=`col`,r.dataset.index=String(n);for(let n=0;n<e-t.length;n++){let e=document.createElement(`span`);e.textContent=``,r.append(e)}t.forEach(e=>{let t=document.createElement(`span`);t.textContent=String(e),r.append(t)}),h.append(r)});for(let e=0;e<b;e++){let t=document.createElement(`div`);t.className=`g-nonogram-clue`,t.dataset.clue=`row`,t.dataset.index=String(e),t.textContent=C[e].join(`  `),h.append(t);for(let t=0;t<b;t++){let n=document.createElement(`button`);n.type=`button`,n.className=`g-nonogram-cell`,n.addEventListener(`click`,()=>H(e,t)),n.addEventListener(`contextmenu`,n=>{n.preventDefault(),U(e,t)}),n.addEventListener(`touchstart`,()=>{O=window.setTimeout(()=>U(e,t),400)},{passive:!0}),[`touchend`,`touchmove`,`touchcancel`].forEach(e=>{n.addEventListener(e,()=>window.clearTimeout(O),{passive:!0})}),h.append(n),j[e*b+t]=n}}},K=()=>{let e=c[v];A[v].length>=e.length&&(A[v]=[]);let t=e.map((e,t)=>t).filter(e=>!A[v].includes(e)),n=t[Math.floor(Math.random()*t.length)];return A[v].push(n),e[n]},q=()=>{window.clearInterval(D),v=p.value,y=s[v],b=y.size,x=K().map(e=>e.split(``).map(Number)),S=Array.from({length:b},()=>Array(b).fill(i)),T=!1,j.length=0,N(),G(),L(),z(),_.hide(),m.disabled=!y.hint,m.classList.toggle(`opacity-50`,!y.hint),f.set(`level`,y.label),f.set(`time`,`0:00`),g.className=`text-sm text-slate-500`,g.textContent=y.hint?`左键涂黑，右键 / 长按标 ✕，卡住了可以用「提示」`:`左键涂黑，右键 / 长按标 ✕`,E=Date.now(),k=`0:00`,D=window.setInterval(()=>{let e=Math.floor((Date.now()-E)/1e3);k=`${Math.floor(e/60)}:${String(e%60).padStart(2,`0`)}`,f.set(`time`,k)},1e3)};return p.addEventListener(`change`,()=>q()),q(),()=>{window.clearInterval(D),window.clearTimeout(O)}}};export{u as default};